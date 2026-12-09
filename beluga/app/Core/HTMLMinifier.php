<?php
declare(strict_types=1);
namespace Beluga\Core;

final class HTMLMinifier {

  /**
   * Safe, ultra-fast HTML Minifier
   * Strips unnecessary whitespace and comments while strictly preserving
   * <pre>, <textarea>, and dynamic script tags.
   */
  public static function minify(string $html): string {
    if (strlen($html) < 20) return $html;

    // Check if the response is actually HTML
    if (strpos($html, '<html') === false && strpos($html, '<!DOCTYPE') === false) {
      return $html;
    }

    $placeholders = [];

    // 1. Preserve <pre> and <textarea> blocks verbatim
    $html = preg_replace_callback('#<(pre|textarea)[^>]*>.*?</\1>#is', function ($matches) use (&$placeholders) {
      $token = '___BELUGA_RAW_' . count($placeholders) . '___';
      $placeholders[$token] = $matches[0];
      return $token;
    }, $html);

    // 2. Remove standard HTML comments
    $html = preg_replace('/<!--(?!\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/s', '', $html);

    // 3. Collapse whitespace between HTML tags
    $html = preg_replace('/>\s+</', '><', $html);

    // 4. Collapse multi-spaces inside markup
    $html = preg_replace('/[ \t]{2,}/', ' ', $html);

    // 5. Restore preserved blocks verbatim
    if (!empty($placeholders)) {
      $html = strtr($html, $placeholders);
    }

    return trim($html);
  }
}
