<?php

declare(strict_types=1);

namespace CoiSA\Http\Test\Regression;

use CoiSA\Http\Message\UploadedFile\FilterInterface;
use CoiSA\Http\Message\UploadedFile\Filter\ExtensionFilter;
use CoiSA\Http\Message\UploadedFile\Filter\FilterAggregator;
use Iterator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UploadedFileInterface;
use ReflectionClass;
use Zend\Diactoros\Stream;
use Zend\Diactoros\UploadedFile;

final class FilterAggregatorTest extends TestCase
{
    public function testEmptyInputAndZeroOneOrTwoFiltersPreserveIteratorAndOrder(): void
    {
        $a = new UploadedFile(new Stream('php://memory', 'r+'), 0, UPLOAD_ERR_OK, 'a.txt', 'text/plain');
        $b = new UploadedFile(new Stream('php://memory', 'r+'), 0, UPLOAD_ERR_OK, 'b.txt', 'text/plain');
        self::assertSame([], iterator_to_array((new FilterAggregator())->filter()));
        self::assertSame([$a, $b], iterator_to_array((new FilterAggregator())->filter($a, $b)));
        $calls = [];
        $first = new class($calls) implements FilterInterface {
            private $calls;
            public function __construct(array &$calls)
            {
                $this->calls =& $calls;
            }
            public function filter(UploadedFileInterface ...$files): Iterator
            {
                $this->calls[] = $files;
                yield from array_reverse($files);
            }
        };
        $second = new class($calls) implements FilterInterface {
            private $calls;
            public function __construct(array &$calls)
            {
                $this->calls =& $calls;
            }
            public function filter(UploadedFileInterface ...$files): Iterator
            {
                $this->calls[] = $files;
                yield from $files;
            }
        };
        self::assertSame([$b, $a], iterator_to_array((new FilterAggregator($first))->filter($a, $b)));
        $calls = [];
        self::assertSame([$b, $a], iterator_to_array((new FilterAggregator($first, $second))->filter($a, $b)));
        self::assertSame([[$a, $b], [$b, $a]], $calls);
        $calls = [];
        $empty = new FilterAggregator(new ExtensionFilter('jpg'), $second);
        self::assertSame([], iterator_to_array($empty->filter($a)));
        self::assertSame([], $calls);
        $factoryFile = realpath(dirname(__DIR__, 2) . '/src/Message/UploadedFile/FilterFactory.php');
        require_once $factoryFile;
        $factoryClasses = array_values(array_filter(
            get_declared_classes(),
            static function (string $class) use ($factoryFile): bool {
                return (new ReflectionClass($class))->getFileName() === $factoryFile;
            }
        ));
        self::assertCount(1, $factoryClasses);
        $factory = (new ReflectionClass($factoryClasses[0]))->newInstance();
        $aggregate = $factory->fromFilters(new ExtensionFilter('txt'));
        self::assertSame([$a, $b], iterator_to_array($aggregate->filter($a, $b)));
    }
}
