<?php

declare(strict_types=1);

namespace Drupal\Tests\canvas\Kernel\CoreBugFix;

use Drupal\canvas\CoreBugFix\ConfigEntityQuery;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Tests\canvas\Kernel\CanvasKernelTestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

#[Group('canvas')]
#[CoversClass(ConfigEntityQuery::class)]
#[RunTestsInSeparateProcesses]
final class ConfigEntityQueryTest extends CanvasKernelTestBase {

  public function testRangeWithStringArguments(): void {
    $storage = $this->container->get(EntityTypeManagerInterface::class)
      ->getStorage('date_format');
    $all_ids = array_values($storage->getQuery()
      ->accessCheck(FALSE)
      ->sort('id')
      ->execute());
    self::assertGreaterThan(3, \count($all_ids));

    $query = $storage->getQuery()
      ->accessCheck(FALSE)
      ->sort('id')
      ->range('1', '2');
    self::assertInstanceOf(ConfigEntityQuery::class, $query);
    self::assertSame(\array_slice($all_ids, 1, 2), array_values($query->execute()));

    $offset_only = $storage->getQuery()
      ->accessCheck(FALSE)
      ->sort('id')
      ->range('0');
    self::assertSame($all_ids, array_values($offset_only->execute()));
  }

}
