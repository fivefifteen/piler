<?php
use \PHPUnit\Framework\TestCase;
use \Piler\Helper\File;
use \Piler\Helper\Format;

class FileTest extends TestCase {
  static $playground = 'tests' . DIRECTORY_SEPARATOR . 'playground' . DIRECTORY_SEPARATOR . 'FileTest';

  protected function setUp(): void {
    File::delete_directory(self::$playground);
    File::create_directory(self::$playground);
  }

  public function tearDown(): void {
    File::delete_directory(self::$playground);
  }

  function writeFile(string $relative, string $contents = '') {
    $path = Format::build_path(self::$playground, $relative);

    File::create_directory(dirname($path));
    file_put_contents($path, $contents);

    return $path;
  }

  function pattern(string $relative) {
    return Format::build_path(self::$playground, $relative);
  }

  public function testGlobReturnsEmptyArrayWhenNothingMatches() {
    $this->assertSame(array(), File::glob($this->pattern('missing/*.js')));
  }

  public function testGlobBraceWithoutDoublestar() {
    $this->writeFile('a.js', 'a');
    $this->writeFile('b.css', 'b');
    $this->writeFile('nested/c.js', 'c');

    $actual = File::glob($this->pattern('*.{js,css}'));
    $expected = array(
      $this->pattern('a.js'),
      $this->pattern('b.css')
    );

    sort($actual);
    sort($expected);

    $this->assertSame($expected, $actual);
  }

  public function testGlobDoublestar() {
    $this->writeFile('a.js', 'a');
    $this->writeFile('nested/b.js', 'b');
    $this->writeFile('nested/deep/c.js', 'c');
    $this->writeFile('nested/skip.txt', 'skip');
    $this->writeFile('other/d.css', 'd');
    $this->writeFile('.hidden/secret.js', 'secret');
    $this->writeFile('nested/.hidden/secret.js', 'secret');

    $actual = File::glob($this->pattern('**/*.js'));

    $expected = array(
      $this->pattern('a.js'),
      $this->pattern('nested/b.js'),
      $this->pattern('nested/deep/c.js')
    );

    $this->assertSame($expected, $actual);
  }

  public function testGlobDoublestarWithBraceBase() {
    $this->writeFile('src/a.js', 'a');
    $this->writeFile('src/deep/b.js', 'b');
    $this->writeFile('lib/c.js', 'c');
    $this->writeFile('other/d.js', 'd');

    $actual = File::glob($this->pattern('{src,lib}/**/*.js'));

    $expected = array(
      $this->pattern('lib/c.js'),
      $this->pattern('src/a.js'),
      $this->pattern('src/deep/b.js')
    );

    $this->assertSame($expected, $actual);
  }

  public function testGlobDoublestarMatchesALiteralFile() {
    $this->writeFile('src/keep.js', 'keep');
    $this->writeFile('src/nested/drop.js', 'drop');
    $this->writeFile('src/nested/deep/keep.js', 'keep');

    $actual = File::glob($this->pattern('src/**/keep.js'));

    $expected = array(
      $this->pattern('src/keep.js'),
      $this->pattern('src/nested/deep/keep.js')
    );

    $this->assertSame($expected, $actual);
  }
}
?>
