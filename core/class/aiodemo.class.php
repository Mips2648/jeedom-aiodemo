<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */

require_once __DIR__  . '/../../../../core/php/core.inc.php';

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}
if (!trait_exists('Mips\JeedomTools\BaseDaemonTrait')) {
    log::add(basename(__FILE__, '.class.php'), 'warning', 'Dépendances composer absentes ou obsolètes');
    return;
}

class aiodemo extends eqLogic {
    use Mips\JeedomTools\EqLogicTrait;
    use Mips\JeedomTools\UnixSocketDaemonTrait;
    use Mips\JeedomTools\PythonRequirementsTrait;

    const PYTHON_PATH = __DIR__ . '/../../resources/venv/bin/python3';

    public static function dependancy_install(): array {
        log::remove(__CLASS__ . '_update');
        return array('script' => __DIR__ . '/../../resources/install_#stype#.sh', 'log' => log::getPathToLog(__CLASS__ . '_update'));
    }

    public static function dependancy_info(): array {
        $return = array();
        $return['log'] = log::getPathToLog(__CLASS__ . '_update');
        $return['progress_file'] = jeedom::getTmpFolder(__CLASS__) . '/dependance';
        $return['state'] = 'ok';
        if (file_exists(jeedom::getTmpFolder(__CLASS__) . '/dependance')) {
            $return['state'] = 'in_progress';
        } elseif (!file_exists(self::PYTHON_PATH)) {
            $return['state'] = 'nok';
        } elseif (!self::pythonRequirementsInstalled(self::PYTHON_PATH, __DIR__ . '/../../resources/requirements.txt')) {
            $return['state'] = 'nok';
        }
        return $return;
    }

    public static function deamon_info() {
        $return = array();
        $return['log'] = __CLASS__;
        $return['launchable'] = 'ok';
        $return['state'] = self::isDaemonRunning() ? 'ok' : 'nok';
        return $return;
    }

    protected static function getDaemonBootstrapData(): array {
        return array(
            'user' => 'Harrison',
            'password' => 'Harrison4Ever'
        );
    }

    public static function cron() {
        $params = [
            'action' => 'ping'
        ];
        self::sendToDaemon($params);
    }

    public static function deamon_start() {
        self::deamon_stop();
        $deamon_info = self::deamon_info();
        if ($deamon_info['launchable'] != 'ok') {
            throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
        }

        return self::launchDaemon(
            self::PYTHON_PATH,
            realpath(__DIR__ . '/../../resources/aiodemod.py'),
            'core/php/jeeaiodemo.php',
            config::byKey('cycle', __CLASS__, 2)
        );
    }

    public static function deamon_stop() {
        self::stopDaemon();
    }

    public static function handleFeedback($message) {
        log::add(__CLASS__, 'debug', 'new feedback:' . json_encode($message));

        $eqLogic = eqLogic::byLogicalId('aiodemo', __CLASS__);
        if (!is_object($eqLogic)) {
            $eqLogic = new self();
            $eqLogic->setLogicalId('aiodemo');
            $eqLogic->setEqType_name(__CLASS__);
            $eqLogic->setIsEnable(1);
            $eqLogic->setIsVisible(1);
            $eqLogic->setName('aiodemo');
            $eqLogic->save();
        }

        foreach ($message as $key => $value) {
            if ($key == 'alert') {
                event::add('jeedom::alert', array(
                    'level' => 'success',
                    'page' => 'aiodemo',
                    'message' => $value
                ));
            }
            $eqLogic->checkAndUpdateCmd($key, $value);
        }
    }

    public function postInsert() {
        $info = ['pingpong', 'Cat', 'Dog', 'Duck', 'Sheep', 'Horse', 'Cow', 'Goat', 'Rabbit'];
        foreach ($info as $id) {
            $cmd = $this->getCmd('info', $id);
            if (!is_object($cmd)) {
                $cmd = new aiodemoCmd();
                $cmd->setLogicalId($id);
                $cmd->setEqLogic_id($this->getId());
                $cmd->setName($id);
                $cmd->setType('info');
                $cmd->setSubType('string');
                $cmd->save();
            }
        }

        $cmd = $this->getCmd('action', 'ping');
        if (!is_object($cmd)) {
            $cmd = new aiodemoCmd();
            $cmd->setLogicalId('ping');
            $cmd->setEqLogic_id($this->getId());
            $cmd->setName('ping');
            $cmd->setType('action');
            $cmd->setSubType('other');
            $cmd->save();
        }

        $cmd = $this->getCmd('action', 'think');
        if (!is_object($cmd)) {
            $cmd = new aiodemoCmd();
            $cmd->setLogicalId('think');
            $cmd->setEqLogic_id($this->getId());
            $cmd->setName('think');
            $cmd->setType('action');
            $cmd->setSubType('message');
            $cmd->save();
        }
    }
}

class aiodemoCmd extends cmd {
    public function execute($_options = array()): bool {
        $params = [
            'action' => $this->getLogicalId()
        ];
        switch ($this->getSubType()) {
            case 'message':
                $params['message'] = !empty($_options['message']) ? $_options['message'] : "Async IO is amazing";
                break;
        }
        return aiodemo::sendToDaemon($params);
    }
}
