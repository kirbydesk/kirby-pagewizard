<?php

/**
 * The project's own scripts (Website › Scripts): one code for all languages,
 * at the very top of the <head> (a consent banner must load first) and before
 * </body> – once "Output the code" is on.
 */
class pwScripts
{
	public static function head(): string
	{
		return self::code('scriptsHead');
	}

	public static function body(): string
	{
		return self::code('scriptsBody');
	}

	private static function code(string $field): string
	{
		$site = site();
		// (the default language's content: the fields are not translated)
		$content = kirby()->multilang() ? $site->content(kirby()->defaultLanguage()->code()) : $site->content();
		if (!$content->get('scriptsShow')->toBool()) return '';
		$code = trim((string) $content->get($field)->value());
		return $code === '' ? '' : $code . "\n";
	}
}
