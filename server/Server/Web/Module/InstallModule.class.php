<?php
/**
 * @name eolinker open source，eolinker开源版本
 * @link https://www.eolinker.com
 * @package eolinker
 * @author www.eolinker.com 广州银云信息科技有限公司 2015-2018

 * eolinker，业内领先的Api接口管理及测试平台，为您提供最专业便捷的在线接口管理、测试、维护以及各类性能测试方案，帮助您高效开发、安全协作。
 * 如在使用的过程中有任何问题，可通过http://help.eolinker.com寻求帮助
 *
 * 注意！eolinker开源版本遵循GPL V3开源协议，仅供用户下载试用，禁止“一切公开使用于商业用途”或者“以eoLinker开源版本为基础而开发的二次版本”在互联网上流通。
 * 注意！一经发现，我们将立刻启用法律程序进行维权。
 * 再次感谢您的使用，希望我们能够共同维护国内的互联网开源文明和正常商业秩序。
 *
 */

class InstallModule
{
    /**
     * 检测环境
     * @param $dbURL string 数据库主机地址
     * @param $dbName string 数据库名
     * @param $dbUser string 数据库用户名
     * @param $dbPassword string 数据库密码
     * @return array
     */
    public function checkoutEnv(&$dbURL, &$dbName, &$dbUser, &$dbPassword)
    {
        $result = array('fileWrite' => 0, 'db' => 0, 'curl' => 0, 'mbString' => 0, 'sessionPath' => 0, 'isInstalled' => 0);
        //检测配置目录写入权限
        try {
            if (file_put_contents(PATH_FW . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'fileWriteTest.txt', 'ok')) {
                $result['fileWrite'] = 1;
                unlink(PATH_FW . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'fileWriteTest.txt');

                //检测导出目录写入权限
                if (file_put_contents('./dump' . DIRECTORY_SEPARATOR . 'fileWriteTest.txt', 'ok')) {
                    $result['fileWrite'] = 1;
                    unlink('./dump' . DIRECTORY_SEPARATOR . 'fileWriteTest.txt');

                    //检测根目录写入权限
                    if (file_put_contents('../fileWriteTest.txt', 'ok')) {
                        $result['fileWrite'] = 1;
                        unlink('../fileWriteTest.txt');
                    } else
                        $result['fileWrite'] = 0;
                } else
                    $result['fileWrite'] = 0;
            } else
                $result['fileWrite'] = 0;
        } catch (\Exception $e) {
            $result['fileWrite'] = '0';
            $result['fileWriteError'] = strval($e->getMessage());
        }
        //检测数据库连接
        try {
            $dbURL = explode(':', $dbURL);
            if (empty($dbURL[1]))
                $dbURL[1] = '3306';

            if (!class_exists('PDO')) {
                $result['db'] = 0;
            } else {
                $conInfo = 'mysql:host=' . $dbURL[0] . ';port=' . $dbURL[1] . ';dbname=' . $dbName . ';charset=utf8';
                if ($con = new \PDO($conInfo, $dbUser, $dbPassword)) {
                    $result['db'] = 1;
                    //检测数据库是否有内容(已经安装过)
                    $stat = $con->query("SELECT * FROM eo_user;");
                    if ($stat) {
                        $table_name = $stat->fetch(\PDO::FETCH_ASSOC);
                        if ($table_name) {
                            $result['isInstalled'] = 1;
                        } else {
                            $result['isInstalled'] = 0;
                        }
                    } else {
                        $result['isInstalled'] = 0;
                    }
                } else {
                    $result['db'] = 0;
                }
            }
        } catch (\Exception $e) {
            $result['db'] = 0;
            $result['dbError'] = strval($e->getMessage());
        }
        //检测CURL
        try {
            if (!function_exists('curl_init')) {
                $result['curl'] = 0;
            } else {
                $ch = curl_init(realpath('./index.php'));
                if ($ch) {
                    curl_close($ch);
                    $result['curl'] = 1;
                } else
                    $result['curl'] = 0;
            }
        } catch (\Exception $e) {
            $result['curl'] = 0;
            $result['curlError'] = strval($e->getMessage());
        }
        //检测mbString
        try {
            if (!function_exists('mb_strlen')) {
                $result['mbString'] = 0;
            } else {
                $len = mb_strlen('test', 'utf8');
                if ($len) {
                    $result['mbString'] = 1;
                } else {
                    $result['mbString'] = 0;
                }
            }
        } catch (\Exception $e) {
            $result['mbString'] = 0;
            $result['mbStringError'] = strval($e->getMessage());
        }
        //检测session路径写入权限
        try {
            if (session_save_path() == '') {
                $session_path = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'C:/Windows/Temp' : '/tmp';
            } else {
                $session_path = session_save_path();
            }
            if (is_writable($session_path)) {
                $result['sessionPath'] = 1;
            } else {
                $result['sessionPath'] = 0;
            }
        } catch (\Exception $e) {
            $result['sessionPath'] = 0;
            $result['sessionPathError'] = strval($e->getMessage());
        }

        return $result;
    }

    /**
     * 写入配置文件
     * @param $dbURL string 数据库主机地址
     * @param $dbName string 数据库名
     * @param $dbUser string 数据库用户名
     * @param $dbPassword string 数据库密码
     * @param $websiteName string 网站名称
     * @param $language string 语言
     * @return bool
     */
    public function createConfigFile(&$dbURL, &$dbName, &$dbUser, &$dbPassword, &$websiteName, &$language)
    {
        require_once PATH_FW . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'env.php';

        $dbURL = explode(':', $dbURL);
        if (empty($dbURL[1]))
            $dbURL[1] = '3306';

        $websiteName = isset($websiteName) ? $websiteName : 'eolinker开源版';
        $language = !empty($language) ? $language : 'zh-cn';
        $values = array(
            'DB_HOST' => $dbURL[0],
            'DB_PORT' => $dbURL[1],
            'DB_USER' => $dbUser,
            'DB_PASSWORD' => $dbPassword,
            'DB_DATABASE' => $dbName,
            'ALLOW_REGISTER' => 'true',
            'ALLOW_UPDATE' => 'true',
            'WEBSITE_NAME' => $websiteName,
            'LANGUAGE' => $language
        );

        $env = '';
        foreach ($values as $name => $value)
            $env .= $name . '=' . eoEnvEncode($value) . PHP_EOL;

        $rootPath = realpath(PATH_FW . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '..');
        $envFile = $rootPath . DIRECTORY_SEPARATOR . '.env';
        if (file_put_contents($envFile, $env, LOCK_EX) === FALSE)
            return FALSE;

        // PHP 配置文件只保留环境加载逻辑，不再写入数据库账号或密码。
        $config = "<?php\nrequire_once __DIR__ . '/env.php';\neoConfigure();\n";
        $configFile = PATH_FW . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'eo_config.php';
        if (file_put_contents($configFile, $config, LOCK_EX) === FALSE)
            return FALSE;

        foreach ($values as $name => $value)
            eoEnvSet($name, $value);

        return TRUE;
    }

    /**
     * 安装数据库
     */
    public
    function installDatabase()
    {
        //读取数据库文件
        $sql = file_get_contents(PATH_FW . DIRECTORY_SEPARATOR . 'db/eolinker_os_mysql.sql');
        $sqlArray = array_filter(explode(';', $sql));
        $dao = new InstallDao;
        $result = $dao->installDatabase($sqlArray);

        return $result;
    }

}

?>