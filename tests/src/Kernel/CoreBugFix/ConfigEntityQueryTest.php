<?php

declare(strict_types=1);

namespace Drupal\Tests\canvas\Kernel\CoreBugFix;

use Drupal\canvas\CoreBugFix\ConfigEntityQuery;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Tests\canvas\Kernel\CanvasKernelTestBase;
use Drupal\Tests\canvas\Kernel\Traits\RequestTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

#[Group('canvas')]
#[CoversClass(ConfigEntityQuery::class)]
#[RunTestsInSeparateProcesses]
final class ConfigEntityQueryTest extends CanvasKernelTestBase {

  use RequestTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'jsonapi',
    'serialization',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('path_alias');
  }

  /**
   * JSON:API passes page[offset] and page[limit] to the query as strings.
   */
  public function testJsonApiPaging(): void {
    $query = $this->container->get(EntityTypeManagerInterface::class)
      ->getStorage('date_format')
      ->getQuery();
    self::assertInstanceOf(ConfigEntityQuery::class, $query);

    $all_ids = $this->getIds([]);
    self::assertGreaterThan(3, \count($all_ids));

    self::assertSame(\array_slice($all_ids, 1, 2), $this->getIds(['offset' => '1', 'limit' => '2']));
    self::assertSame(\array_slice($all_ids, 2), $this->getIds(['offset' => '2']));
  }

  /**
   * Requests the date formats through JSON:API and returns their UUIDs.
   *
   * @param array<string, string> $page
   *   The page query parameter.
   *
   * @return list<string>
   *   The date format UUIDs, in order.
   */
  private function getIds(array $page): array {
    $request = Request::create('/jsonapi/date_format/date_format', 'GET', [
      'sort' => 'drupal_internal__id',
      'page' => $page,
    ]);
    $response = $this->request($request);
    self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    $document = json_decode((string) $response->getContent(), TRUE, flags: \JSON_THROW_ON_ERROR);
    self::assertIsArray($document);
    self::assertIsArray($document['data']);
    $ids = [];
    foreach ($document['data'] as $resource) {
      self::assertIsArray($resource);
      self::assertIsString($resource['id']);
      $ids[] = $resource['id'];
    }
    return $ids;
  }

}
