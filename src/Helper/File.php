<?php
namespace Piler\Helper;

class File {
  static function create_directory($dir) {
    if (!is_dir($dir)) {
      return mkdir($dir, 0777, true);
    }
  }

  static function delete_directory($dir) {
    if (!is_dir($dir)) return false;

    $cwd = getcwd();
    $realpath = realpath($dir);
    if (!$dir || $realpath === $cwd || !str_starts_with($realpath, $cwd)) {
      throw new \Error("Safety net triggered while trying to delete {$dir}");
      exit(1);
    }

    $files = glob(preg_replace('/(\*|\?|\[)/', '[$1]', $dir) . '/{,.}*', GLOB_BRACE);

    foreach ($files as $file) {
      if ($file == $dir . '/.' || $file == $dir . '/..') continue;
      is_dir($file) ? self::delete_directory($file) : self::delete_file($file);
    }

    return @rmdir($dir);
  }

  static function delete_file($file) {
    if (is_file($file)) {
      return @unlink($file);
    }
  }

  static function get_directories(string $dir) {
    $root = $dir === '' ? '.' : $dir;

    if (!is_dir($root)) return array();

    $dirs = array($dir);
    $iterator = new \RecursiveIteratorIterator(
      new \RecursiveCallbackFilterIterator(
        new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
        function ($file) {
          return $file->isDir() && !str_starts_with($file->getFilename(), '.');
        }
      ),
      \RecursiveIteratorIterator::SELF_FIRST
    );

    foreach($iterator as $file) {
      $path = $file->getPathname();

      if ($dir === '') $path = substr($path, 2);

      $dirs[] = $path;
    }

    return $dirs;
  }

  static function glob(string $pattern) {
    $segments = explode('/', $pattern);
    $index = array_search('**', $segments, true);

    if ($index === false) return glob($pattern, GLOB_BRACE) ?: array();

    $base = implode('/', array_slice($segments, 0, $index));
    $rest = implode('/', array_slice($segments, $index + 1)) ?: '*';
    $files = array();

    if ($base === '' && $index > 0) $base = '/';

    $base_dirs = $base === '' ? array('') : (glob($base, GLOB_BRACE | GLOB_ONLYDIR) ?: array());

    foreach($base_dirs as $base_dir) {
      foreach(self::get_directories($base_dir) as $dir) {
        $dir_pattern = preg_replace('/(\*|\?|\[)/', '[$1]', rtrim($dir, '/'));
        $files = array_merge($files, self::glob($dir === '' ? $rest : "{$dir_pattern}/{$rest}"));
      }
    }

    $files = array_values(array_unique($files));
    sort($files, SORT_STRING);

    return $files;
  }

  static function get_json($path) {
    $contents = @file_get_contents($path);

    if ($contents === false) {
      throw new \Error("Could not load $path");
    }

    $json = @json_decode($contents, true);

    if ($json === null) {
      throw new \Error("$path did not return valid JSON");
    }

    return $json;
  }

  function get_relative_path(string $from, string $to) {
    $separator = DIRECTORY_SEPARATOR;
    $from = str_replace(array('/', '\\'), $separator, $from);
    $to = str_replace(array('/', '\\'), $separator, $to);
    $from_parts = explode($separator, rtrim($from, $separator));
    $to_parts = explode($separator, rtrim($to, $separator));

    while(count($from_parts) && count($to_parts) && ($from_parts[0] == $to_parts[0])) {
      array_shift($from_parts);
      array_shift($to_parts);
    }

    return str_pad('', count($from_parts) * 3, '..' . $separator).implode($separator, $to_parts);
  }
}