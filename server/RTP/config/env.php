<?php
/**
 * 从项目根目录加载 .env，不执行文件中的任何代码。
 * 已存在的系统或 Web 服务器环境变量优先，包括显式设置的空字符串。
 */
function eoEnvSet($name, $value)
{
    $value = (string) $value;
    putenv($name . '=' . $value);
    $_ENV[$name] = $value;
    $_SERVER[$name] = $value;
}

function eoEnvValue($name, $default = NULL)
{
    $value = getenv($name);
    if ($value !== FALSE)
        return $value;
    if (array_key_exists($name, $_ENV))
        return $_ENV[$name];
    if (array_key_exists($name, $_SERVER))
        return $_SERVER[$name];
    return $default;
}

function eoEnvBoolean($name, $default)
{
    $value = eoEnvValue($name);
    if ($value === NULL)
        return $default;

    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $value === NULL ? $default : $value;
}

function eoEnvEncode($value)
{
    $value = (string) $value;

    // 普通值不加引号，保持与 docker run --env-file 的解析行为兼容。
    if ($value !== '' && $value === trim($value) && !preg_match('/[\r\n\t]|\s#/', $value) && $value[0] !== '"' && $value[0] !== "'")
        return $value;
    if ($value === '')
        return '';

    return '"' . str_replace(
        array('\\', '"', "\n", "\r", "\t"),
        array('\\\\', '\\"', '\\n', '\\r', '\\t'),
        (string) $value
    ) . '"';
}

function eoLoadEnv($file)
{
    if (!is_readable($file))
        return;

    $lines = file($file, FILE_IGNORE_NEW_LINES);
    if ($lines === FALSE)
        return;

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0)
            continue;

        if (strpos($line, 'export ') === 0)
            $line = ltrim(substr($line, 7));

        if (!preg_match('/^([a-z_][a-z0-9_]*)=(.*)$/i', $line, $matches))
            continue;

        $name = $matches[1];
        if (getenv($name) !== FALSE || array_key_exists($name, $_ENV) || array_key_exists($name, $_SERVER))
            continue;

        $value = trim($matches[2]);
        if ($value !== '' && $value[0] === '"') {
            if (!preg_match('/^"((?:\\\\.|[^"\\\\])*)"(?:\s*#.*)?$/s', $value, $valueMatches))
                continue;

            $value = preg_replace_callback('/\\\\(.)/s', static function ($matches) {
                $escapes = array('n' => "\n", 'r' => "\r", 't' => "\t", '"' => '"', '\\' => '\\');
                return array_key_exists($matches[1], $escapes) ? $escapes[$matches[1]] : '\\' . $matches[1];
            }, $valueMatches[1]);
        } elseif ($value !== '' && $value[0] === "'") {
            if (!preg_match("/^'((?:\\\\.|[^'\\\\])*)'(?:\\s*#.*)?$/s", $value, $valueMatches))
                continue;

            $value = preg_replace_callback('/\\\\(.)/s', static function ($matches) {
                return in_array($matches[1], array("'", '\\'), TRUE) ? $matches[1] : '\\' . $matches[1];
            }, $valueMatches[1]);
        } else {
            $value = trim(preg_split('/\s+#/', $value, 2)[0]);
        }

        eoEnvSet($name, $value);
    }
}

function eoConfigure()
{
    eoLoadEnv(dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . '.env');

    defined('DB_URL') or define('DB_URL', eoEnvValue('DB_HOST', '&{DB_HOST}'));
    defined('DB_PORT') or define('DB_PORT', eoEnvValue('DB_PORT', '3306'));
    defined('DB_USER') or define('DB_USER', eoEnvValue('DB_USER', '&{DB_USER}'));
    defined('DB_PASSWORD') or define('DB_PASSWORD', eoEnvValue('DB_PASSWORD', '&{DB_PASSWORD}'));
    defined('DB_NAME') or define('DB_NAME', eoEnvValue('DB_DATABASE', '&{DB_DATABASE}'));

    defined('ALLOW_REGISTER') or define('ALLOW_REGISTER', eoEnvBoolean('ALLOW_REGISTER', TRUE));
    defined('ALLOW_UPDATE') or define('ALLOW_UPDATE', eoEnvBoolean('ALLOW_UPDATE', TRUE));
    defined('WEBSITE_NAME') or define('WEBSITE_NAME', eoEnvValue('WEBSITE_NAME', 'eoLinker开源版本'));
    defined('DB_TABLE_PREFIXION') or define('DB_TABLE_PREFIXION', 'eo');
    defined('LANGUAGE') or define('LANGUAGE', eoEnvValue('LANGUAGE', 'zh-cn'));
}
