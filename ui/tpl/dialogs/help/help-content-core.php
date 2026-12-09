<?php
/**
 * Template:Dialog:Help Content
 * 
 * @title      Help Content - Core
 * @desc       Template for the help content - loaded both directly and with AJAX inside [data-role="content"]
 * @copyright  (c) 2021, Stephino
 * @author     Mark Jivko <stephino.team@gmail.com>
 * @package    stephino-rpg
 * @license    GPL v3+, https://gnu.org/licenses/gpl-3.0.txt
 */
!defined('STEPHINO_RPG_ROOT') && exit();

/* @var $configObject Stephino_Rpg_Config_Core */
/* @var $itemId string */
?>
<div class="col-12 p-2 text-center">
    <h4>
        <span data-click="dialog" data-click-args="dialogSettingsAbout"><?php echo Stephino_Rpg_Utils_Lingo::getGameName();?></span>
    </h4>
    <?php if (!Stephino_Rpg_Utils_Themes::getActive()->isDefault()):?>
        <h6><?php echo esc_html__('Customized by', 'wp-rpg');?> <?php echo esc_html(get_bloginfo('name'));?></h6>
    <?php endif;?>
</div>
<?php 
    require Stephino_Rpg_Renderer_Ajax_Dialog_Help::dialogTemplatePath(
        Stephino_Rpg_Renderer_Ajax_Dialog_Help::TEMPLATE_FRAGMENT_DESCRIPTION
    );
?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_ADMIN == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Game admins', 'wp-rpg');?></span></h6>
    <ul>
        <?php if (Stephino_Rpg_Cache_User::get()->isGameAdmin()):?>
            <li><b><?php echo esc_html__('You are a game admin', 'wp-rpg');?>!</b></li>
        <?php endif;?>
        <li><?php echo esc_html__('They decide the rules of the game, as they are presented here', 'wp-rpg');?></li>
        <li>
            <?php 
                echo sprintf(
                    /* translators: %s: link to the game master help section. */
                    esc_html__('They have full control over all players and %s', 'wp-rpg'),
                    '<span'
                        . ' data-effect="helpMenuItem"'
                        . ' data-effect-args="' . Stephino_Rpg_Config_Core::KEY . ',' . Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_MASTER . '">'
                            . esc_html__('Game masters', 'wp-rpg')
                    . '</span>'
                );
            ?>
        </li>
        <li><?php echo esc_html__('They cannot be demoted', 'wp-rpg');?></li>
    </ul>
</div>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_MASTER == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Game masters', 'wp-rpg');?></span></h6>
    <ul>
        <?php if (Stephino_Rpg_Cache_User::get()->isGameMaster()):?>
            <li><b><?php echo esc_html__('You are a game master', 'wp-rpg');?>!</b></li>
        <?php endif;?>
        <li><?php echo esc_html__('They get access to extra information about players', 'wp-rpg');?></li>
        <li>
            <?php 
                echo $configObject->getGmPromote()
                    ? esc_html__('They promote and demote other players and game masters, including themselves', 'wp-rpg')
                    : esc_html__('They cannot promote or demote other players', 'wp-rpg');
            ?>
        </li>
        <?php if ($configObject->getChatRoom() && $configObject->getGmModChat()):?>
            <li><?php echo esc_html__('They can moderate the chat room', 'wp-rpg');?></li>
        <?php endif;?>
        <?php if ($configObject->getPtfEnabled() && $configObject->getGmModPtfs()):?>
            <li>
                <span 
                    data-effect="helpMenuItem"
                    data-effect-args="<?php echo Stephino_Rpg_Config_Core::KEY;?>,<?php echo Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_ARENA;?>">
                    <?php echo esc_html__('Game arena', 'wp-rpg');?>
                </span>: <?php echo esc_html__('They can review, edit and delete games', 'wp-rpg');?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getConsoleEnabled() && $configObject->getGmCli()):?>
            <li>
                <span
                    data-effect="helpMenuItem"
                    data-effect-args="<?php echo Stephino_Rpg_Config_Core::KEY;?>,<?php echo Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_CONSOLE;?>">
                    <?php echo esc_html__('Game console', 'wp-rpg');?>
                </span>: <?php echo esc_html__('They can control all game resources, including the flow of time', 'wp-rpg');?>
            </li>
        <?php endif;?>
    </ul>
</div>
<?php if ($configObject->getSentryEnabled()):?>
    <div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_SENTRIES == $itemId ? 'framed active' : '');?>">
        <h6 class="heading"><span><?php echo $configObject->getConfigSentriesName(true);?></span></h6>
        <ul>
            <li>
                <?php echo esc_html__('Challenge other players in order to improve your abilities', 'wp-rpg');?>:
                <ul>
                    <?php foreach (Stephino_Rpg_Db::get()->modelSentries()->getLabels() as $labelName):?>
                    <li><?php echo esc_html($labelName);?></li>
                    <?php endforeach;?>
                </ul>
            </li>
            <li>
                <?php 
                    echo $configObject->getSentryMaxLevel() > 0
                        ? sprintf(
                            /* translators: %s: maximum ability level. */
                            __('The maximum level you can achieve for each ability is %s', 'wp-rpg'),
                            '<b>' . $configObject->getSentryMaxLevel() . '</b>'
                        )
                        : __('There is no limit to how much you can improve your abilities', 'wp-rpg');
                ?>
            </li>
            <?php if ($configObject->getSentryLootGold() > 0 || $configObject->getSentryLootResearch() > 0):?>
                <li>
                    <?php echo esc_html__('You can take loot from your enemies if you win the challenge', 'wp-rpg');?>
                </li>
            <?php endif;?>
            <?php if ($configObject->getSentryReward() > 0):?>
                <li>
                    <?php echo sprintf(
                        /* translators: %s: configured gem resource name. */
                        esc_html__('You will also earn rewards (%s)', 'wp-rpg'),
                        '<b>' . $configObject->getResourceGemName(true) . '</b>'
                    );?>
                </li>
            <?php endif;?>
            <?php if ($configObject->getSentryLootGold() > 0 || $configObject->getSentryLootResearch() > 0 || $configObject->getSentryReward() > 0):?>
                <li>
                    <?php 
                        echo sprintf(
                            /* translators: %s: success probability. */
                            esc_html__('%s chance of success or lower: you will receive the entire reward', 'wp-rpg'),
                            '<b>50%</b>'
                        );?><br/>
                    <?php 
                        echo sprintf(
                            /* translators: 1: success probability, 2: reward percentage. */
                            esc_html__('%1$s chance of success: your final reward will be reduced to %2$s', 'wp-rpg'),
                            '<b>100%</b>',
                            '<b>' . $configObject->getSentryOPYield() . '%</b>'
                        );
                    ?>
                </li>
            <?php endif;?>
            <li><?php echo esc_html__('If leave your base when you are attacked you automatically lose', 'wp-rpg');?></li>
        </ul>
    </div>
<?php endif;?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_RES == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Common resources', 'wp-rpg');?></span></h6>
    <div class="col-12 text-center">
        <?php 
            echo sprintf(
                esc_html__('These resources are accessible everywhere', 'wp-rpg'),
                $configObject->getConfigCitiesName(true)
            );
        ?>
    </div>
    <?php if (null !== $configObject->getResourceGoldDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_GOLD;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceGoldName(true);?></b>:
                    <?php echo $configObject->getResourceGoldDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceGemDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_GEM;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceGemName(true);?></b>:
                    <?php echo $configObject->getResourceGemDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceResearchDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_RESEARCH;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceResearchName(true);?></b>:
                    <?php echo $configObject->getResourceResearchDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
</div>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_CITY_RES == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php 
        echo sprintf(
            /* translators: %s: configured name for a city. */
            esc_html__('%s: resources', 'wp-rpg'),
            $configObject->getConfigCityName(true)
        );
    ?></span></h6>
    <div class="col-12 text-center">
        <?php 
            echo sprintf(
                /* translators: %s: configured name for cities. */
                esc_html__('These resources are generated and stored in: %s', 'wp-rpg'),
                $configObject->getConfigCitiesName(true)
            );
        ?>
    </div>
    <?php if (null !== $configObject->getResourceAlphaDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_ALPHA;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceAlphaName(true);?></b>:
                    <?php echo $configObject->getResourceAlphaDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceBetaDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_BETA;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceBetaName(true);?></b>:
                    <?php echo $configObject->getResourceBetaDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceGammaDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_GAMMA;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceGammaName(true);?></b>:
                    <?php echo $configObject->getResourceGammaDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceExtra1Description(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_EXTRA_1;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceExtra1Name(true);?></b>:
                    <?php echo $configObject->getResourceExtra1Description(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getResourceExtra2Description(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_RES_EXTRA_2;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getResourceExtra2Name(true);?></b>:
                    <?php echo $configObject->getResourceExtra2Description(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
</div>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_CITY_METRICS == $itemId ? 'framed active' : '');?>">
    <h6 class="heading">
        <span><?php 
            echo sprintf(
                /* translators: %s: configured name for a city. */
                esc_html__('%s: metrics', 'wp-rpg'),
                $configObject->getConfigCityName(true)
            );
        ?></span>
    </h6>
    <div class="col-12 text-center">
        <?php 
            echo sprintf(
                /* translators: %s: configured name for a city. */
                esc_html__('%s: these metrics are not affected by workers', 'wp-rpg'),
                $configObject->getConfigCityName(true)
            );
        ?>
    </div>
    <?php if (null !== $configObject->getMetricPopulationDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_MTR_POPULATION;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getMetricPopulationName(true);?></b>:
                    <?php echo $configObject->getMetricPopulationDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getMetricSatisfactionDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_MTR_SATISFACTION;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getMetricSatisfactionName(true);?></b>:
                    <?php echo $configObject->getMetricSatisfactionDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
    <?php if (null !== $configObject->getMetricStorageDescription(true)):?>
        <div class="col-12">
            <span class="res res-<?php echo Stephino_Rpg_Renderer_Ajax::RESULT_MTR_STORAGE;?>">
                <div class="icon"></div>
                <span>
                    <b><?php echo $configObject->getMetricStorageName(true);?></b>:
                    <?php echo $configObject->getMetricStorageDescription(true);?>
                </span>
            </span>
        </div>
    <?php endif;?>
</div>
<?php if ($configObject->getConsoleEnabled() && (Stephino_Rpg::get()->isDemo() || Stephino_Rpg_Cache_User::get()->isElevated(Stephino_Rpg_Cache_User::PERM_CLI))):?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_CONSOLE == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Game console', 'wp-rpg');?></span></h6>
    <ul>
        <li>
            <?php 
                echo sprintf(
                    /* translators: %s: keyboard shortcut. */
                    esc_html__('You can toggle the game console visibility with %s', 'wp-rpg'),
                    '<b>Alt+Ctrl+C</b>'
                );
            ?>
        </li>
        <li>
            <?php echo esc_html__('The console allows you a fine level of control over the game', 'wp-rpg');?>
        </li>
    </ul>
</div>
<?php endif;?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_SCORE == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Total score', 'wp-rpg');?></span></h6>
    <div class="col-12 text-center">
        <?php echo esc_html__('Your total score is calculated as follows:', 'wp-rpg');?>
    </div>
    <ul>
        <?php if (0 != $configObject->getScoreQueueBuilding()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: points gained or lost, 2: configured building name. */
                        esc_html__('%1$s for each upgrade (%2$s) multiplied by level', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreQueueBuilding() > 0 ? '+' : '') . $configObject->getScoreQueueBuilding() . '</b> ' 
                            . _n('point', 'points', $configObject->getScoreQueueBuilding(), 'wp-rpg'),
                        $configObject->getConfigBuildingName(true)
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if (0 != $configObject->getScoreQueueEntity()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: points gained or lost. */
                        esc_html__('%s for each entity recruited', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreQueueEntity() > 0 ? '+' : '') . $configObject->getScoreQueueEntity() . '</b> '
                            . _n('point', 'points', $configObject->getScoreQueueEntity(), 'wp-rpg')
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if (0 != $configObject->getScoreQueueResearch()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: points gained or lost, 2: configured research field name. */
                        esc_html__('%1$s for each upgrade (%2$s) multiplied by level', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreQueueResearch() > 0 ? '+' : '') . $configObject->getScoreQueueResearch() . '</b> ' 
                            . _n('point', 'points', $configObject->getScoreQueueResearch(), 'wp-rpg'),
                        $configObject->getConfigResearchFieldName(true)
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if (0 != $configObject->getScoreBattleDefeat()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: points gained or lost. */
                        esc_html__('%s for each defeat', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreBattleDefeat() > 0 ? '+' : '') . $configObject->getScoreBattleDefeat() . '</b> '
                            . _n('point', 'points', $configObject->getScoreBattleDefeat(), 'wp-rpg')
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if (0 != $configObject->getScoreBattleDraw()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: points gained or lost. */
                        esc_html__('%s for each impasse', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreBattleDraw() > 0 ? '+' : '') . $configObject->getScoreBattleDraw() . '</b> '
                            . _n('point', 'points', $configObject->getScoreBattleDraw(), 'wp-rpg')
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if (0 != $configObject->getScoreBattleVictory()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: points gained or lost. */
                        esc_html__('%s for each victory', 'wp-rpg'),
                        '<b>' . ($configObject->getScoreBattleVictory() > 0 ? '+' : '') . $configObject->getScoreBattleVictory() . '</b> '
                            . _n('point', 'points', $configObject->getScoreBattleVictory(), 'wp-rpg')
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getPtfEnabled() && 0 != $configObject->getPtfScore()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: points gained or lost. */
                        esc_html__('%s for each game arena victory', 'wp-rpg'),
                        '<b>' . ($configObject->getPtfScore() > 0 ? '+' : '') . $configObject->getPtfScore() . '</b> '
                            . _n('point', 'points', $configObject->getPtfScore(), 'wp-rpg')
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getSentryEnabled() && 0 != $configObject->getSentryScore()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: points gained or lost, 2: configured name for sentries. */
                        esc_html__('%1$s for each challenge you win (%2$s)', 'wp-rpg'),
                        '<b>' . ($configObject->getSentryScore() > 0 ? '+' : '') . $configObject->getSentryScore() . '</b> '
                            . _n('point', 'points', $configObject->getSentryScore(), 'wp-rpg'),
                        '<b>' . $configObject->getConfigSentriesName(true) . '</b>'
                    );
                ?>
            </li>
        <?php endif;?>
    </ul>
</div>
<?php 
    if ($configObject->getPtfEnabled()):
        // Platformer has a reward
        $ptfHasRewad = (
            // Player reward
            $configObject->getPtfRewardPlayer() > 0
            || (
                // Author reward
                $configObject->getPtfAuthorLimit() > 0
                && $configObject->getPtfRewardAuthor() > 0
            )
        );
?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_GAME_ARENA == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Game arena', 'wp-rpg');?></span></h6>
    <ul>
        <li><?php echo esc_html__('Objective: collect all the gems then pass through the gate', 'wp-rpg');?></li>
        <?php if ($configObject->getPtfRewardPlayer() > 0):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: reward amount and configured gem resource name. */
                        esc_html__('Win to get %s', 'wp-rpg'),
                        '<b>' . $configObject->getPtfRewardPlayer() . '</b> ' . $configObject->getResourceGemName(true)
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getPtfAuthorLimit() > 0):?>
            <?php if ($configObject->getPtfRewardAuthor() > 0):?>
                <li>
                    <?php 
                        echo sprintf(
                            /* translators: %s: reward amount and configured gem resource name. */
                            esc_html__('Earn %s each time a game you created is won', 'wp-rpg'),
                            '<b>' . $configObject->getPtfRewardAuthor() . '</b> ' . $configObject->getResourceGemName(true)
                        );
                    ?>
                </li>
            <?php endif;?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: maximum number of games. */
                        esc_html__('Each player can create a maximum of %s', 'wp-rpg'),
                        '<b>' . $configObject->getPtfAuthorLimit() . '</b> ' 
                            . esc_html(_n('game', 'games', $configObject->getPtfAuthorLimit(), 'wp-rpg'))
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($ptfHasRewad):?>
            <li>
                <?php 
                    if ($configObject->getPtfRewardResetHours() > 0) {
                        echo sprintf(
                            /* translators: %s: reset period in hours. */
                            esc_html__('Rewards reset after %s', 'wp-rpg'),
                            '<b>' . $configObject->getPtfRewardResetHours() . '</b> ' 
                                . esc_html(_n('hour', 'hours', $configObject->getPtfRewardResetHours(), 'wp-rpg'))
                        );
                    } else {
                        echo esc_html__('Rewards are earned only once', 'wp-rpg');
                    }
                ?>
            </li>
        <?php endif;?>
        <li><?php echo esc_html__('Players are not allowed to delete games', 'wp-rpg');?></li>
        <li><?php 
            echo $configObject->getPtfStrikes() > 1
                ? sprintf(
                    /* translators: %s: strike limit. */
                    esc_html__('Players are not allowed to edit or create games after %s strikes (suspended games)', 'wp-rpg'),
                    '<b>' . $configObject->getPtfStrikes() . '</b>'
                )
                : __('Players are not allowed to edit or create new games after one of their games gets suspended', 'wp-rpg');
        ?></li>
    </ul>
</div>
<?php endif;?>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_ROBOTS == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Robots', 'wp-rpg');?></span></h6>
    <ul>
        <?php if ($configObject->getRobotTimeLapsesPerRequest() > 0):?>
            <li>
                <?php
                    if ($configObject->getInitialRobotsPerUser() > 0) {
                        echo sprintf(
                            /* translators: 1: number of robots, 2: singular or plural word for robots. */
                            esc_html__('%1$s new %2$s are spawned for each player', 'wp-rpg'),
                            '<b>' . $configObject->getInitialRobotsPerUser() . '</b>',
                            _n('robot', 'robots', $configObject->getInitialRobotsPerUser(), 'wp-rpg')
                        );
                    } else {
                        echo esc_html__('No new robots are spawned with new players', 'wp-rpg');
                    }
                ?>
            </li>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: waiting period in hours. */
                        esc_html__('Robots wait for %s between attacks', 'wp-rpg'),
                        '<b>' . $configObject->getRobotsTimeout() . '</b> ' 
                            . esc_html(_n('hour', 'hours', $configObject->getRobotsTimeout(), 'wp-rpg'))
                    );
                ?>
            </li>
            <li>
                <?php echo esc_html__('Robots aggression', 'wp-rpg');?>:
                <b><?php 
                    switch ($configObject->getRobotsAggression()) {
                        case Stephino_Rpg_Config_Core::ROBOT_AGG_LOW:
                            echo __('Low', 'wp-rpg');
                            break;

                        case Stephino_Rpg_Config_Core::ROBOT_AGG_MEDIUM:
                            echo __('Medium', 'wp-rpg');
                            break;

                        case Stephino_Rpg_Config_Core::ROBOT_AGG_HIGH:
                            echo __('High', 'wp-rpg');
                            break;

                    }
                ?></b> - <?php 
                    switch ($configObject->getRobotsAggression()) {
                        case Stephino_Rpg_Config_Core::ROBOT_AGG_LOW:
                            echo __('do not fight back, do not initiate attacks', 'wp-rpg');
                            break;

                        case Stephino_Rpg_Config_Core::ROBOT_AGG_MEDIUM:
                            echo __('fight back, do not initiate attacks', 'wp-rpg');
                            break;

                        case Stephino_Rpg_Config_Core::ROBOT_AGG_HIGH:
                            echo __('fight back, initiate attacks', 'wp-rpg');
                            break;

                    }
                ?>
            </li>
        <?php if ($configObject->getSentryEnabled() && Stephino_Rpg_Config_Core::ROBOT_AGG_LOW !== $configObject->getRobotsAggression()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: name of the sentry type. */
                        esc_html__('Robots will challenge other players with %s', 'wp-rpg'),
                        '</b>' . $configObject->getConfigSentriesName(true) . '</b>'
                    );
                ?>
            </li>
        <?php endif;?>
            <li>
                <?php echo esc_html__('The fervor of robots', 'wp-rpg');?>: <b><?php echo $configObject->getRobotsFervor();?>%</b>
            </li>
        <?php else:?>
            <li><?php echo esc_html__('Robots are disabled', 'wp-rpg');?></li>
        <?php endif;?>
    </ul>
</div>
<div class="col-12 p-2 <?php echo (Stephino_Rpg_Renderer_Ajax_Dialog_Help::CORE_SECTION_RULES == $itemId ? 'framed active' : '');?>">
    <h6 class="heading"><span><?php echo esc_html__('Game rules', 'wp-rpg');?></span></h6>
    <ul>
        <li><?php echo esc_html__('Resource gathering may require workers', 'wp-rpg');?></li>
        <?php if (count($configObject->cityInitialBuildings())):?>
            <li>
                <?php if (count($configObject->cityInitialBuildings()) > 1):?>
                    <?php 
                        echo sprintf(
                            /* translators: 1: configured name for cities, 2: configured name for buildings. */
                            esc_html__('%1$s: when newly founded, they get the following %2$s:', 'wp-rpg'),
                            $configObject->getConfigCitiesName(true),
                            $configObject->getConfigBuildingsName(true)
                        );
                    ?>
                    <ul>
                        <?php foreach ($configObject->cityInitialBuildings() as $buildingConfig):?>
                        <li>
                            <span 
                                data-effect="helpMenuItem"
                                data-effect-args="<?php echo $buildingConfig->keyCollection();?>,<?php echo $buildingConfig->getId();?>">
                                <?php echo $buildingConfig->getName(true);?>
                            </span>
                            <?php if ($buildingConfig->isMainBuilding()):?>
                                (<?php echo esc_html__('main', 'wp-rpg');?>)
                            <?php endif;?>
                        </li>
                        <?php endforeach;?>
                    </ul>
                <?php 
                    else: 
                        $cityInitialBuilding = current($configObject->cityInitialBuildings());
                ?>
                    <?php 
                        echo sprintf(
                            /* translators: 1: configured name for cities, 2: initial building name. */
                            esc_html__('%1$s: Initialized with a level 1 %2$s', 'wp-rpg'),
                            $configObject->getConfigCitiesName(true),
                            '<span data-effect="helpMenuItem" data-effect-args="' . $cityInitialBuilding->keyCollection() . ',' . $cityInitialBuilding->getId() . '">'
                                . $cityInitialBuilding->getName(true)
                            . '</span>'
                        );
                    ?>
                    <?php if ($cityInitialBuilding->isMainBuilding()):?>
                        (<?php echo esc_html__('main', 'wp-rpg');?>)
                    <?php endif;?>
                <?php endif; ?>
            </li>
        <?php endif;?>
        <li>
            <?php 
                if ($configObject->getMessageDailyLimit() <= 0) {
                    echo esc_html__('Contact between players is forbidden', 'wp-rpg');
                } else {
                    echo sprintf(
                        /* translators: 1: message limit, 2: singular or plural word for messages. */
                        esc_html__('Each player can send a maximum of %1$s %2$s per day', 'wp-rpg'),
                        '<b>' . $configObject->getMessageDailyLimit() . '</b>',
                        _n('message', 'messages', $configObject->getMessageDailyLimit(), 'wp-rpg')
                    );
                }
            ?>
        </li>
        <li>
            <?php 
                echo sprintf(
                    /* translators: %s: maximum number of messages. */
                    esc_html__('Your inbox can hold a maximum of %s messages', 'wp-rpg'),
                    '<b>' . $configObject->getMessageInboxLimit() . '</b>'
                );
            ?>
        </li>
        <li>
            <?php
                echo sprintf(
                    /* translators: 1: number of days, 2: singular or plural word for days. */
                    esc_html__('Messages are automatically deleted after %1$s %2$s', 'wp-rpg'),
                    '<b>' . $configObject->getMessageMaxAge() . '</b>',
                    _n('day', 'days', $configObject->getMessageMaxAge(), 'wp-rpg')
                );
            ?>
        </li>
        <li>
            <?php 
                if ($configObject->getTravelTime() > 0) {
                    echo sprintf(
                        /* translators: 1: configured name for cities, 2: travel time in seconds. */
                        esc_html__('The distance between %1$s is traveled in %2$s seconds', 'wp-rpg'),
                        $configObject->getConfigCitiesName(true),
                        '<b>' . $configObject->getTravelTime() . '</b>'
                    );
                } else {
                    echo esc_html__('All travel is instantaneous', 'wp-rpg');
                }
            ?>
        </li>
        <li>
            <?php 
                if ($configObject->getInitialIslandsCount() > 0) {
                    echo sprintf(
                        /* translators: 1: number of islands, 2: configured singular or plural name for islands. */
                        esc_html__('The game world was initialized with %1$s %2$s (empty)', 'wp-rpg'),
                        '<b>' . $configObject->getInitialIslandsCount() . '</b>',
                        1 == $configObject->getInitialIslandsCount()
                            ? $configObject->getConfigIslandName()
                            : $configObject->getConfigIslandsName()
                    );
                } else {
                    echo sprintf(
                        /* translators: %s: configured name for islands. */
                        esc_html__('The game world was initialized with no %s', 'wp-rpg'),
                        $configObject->getConfigIslandsName()
                    );
                }
            ?>
        </li>
        <li>
            <?php 
                if ($configObject->getInitialIslandsPerUser() > 0) {
                    echo sprintf(
                        /* translators: 1: number of islands, 2: configured name for islands. */
                        esc_html__('%1$s new %2$s are created for each player', 'wp-rpg'),
                        '<b>' . $configObject->getInitialIslandsPerUser() . '</b>',
                        $configObject->getConfigIslandsName()
                    );
                } else {
                    echo sprintf(
                        /* translators: %s: configured name for islands. */
                        esc_html__('No new %s are created with new players', 'wp-rpg'),
                        $configObject->getConfigIslandsName()
                    );
                }
            ?>
        </li>
        <li>
            <?php 
                if ($configObject->getRobotTimeLapsesPerRequest() > 0) {
                    echo sprintf(
                        /* translators: 1: number of actions, 2: singular or plural word for actions. */
                        esc_html__('Each player action triggers %1$s %2$s by robots', 'wp-rpg'),
                        '<b>' . $configObject->getRobotTimeLapsesPerRequest() . '</b>',
                        _n('action', 'actions', $configObject->getRobotTimeLapsesPerRequest(), 'wp-rpg')
                    );
                } else {
                    echo esc_html__('All robots are inactive', 'wp-rpg');
                }
            ?>
        </li>
        <?php if (Stephino_Rpg_Cache_User::get()->isElevated()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: cooldown in seconds. */
                        esc_html__('The cool-down period between time-lapse procedures is %s seconds for each player', 'wp-rpg'),
                        '<b>' . $configObject->getTimeLapseCooldown() . '</b>'
                    );
                ?>
            </li>
        <?php endif;?>
        <li>
            <?php 
                echo sprintf(
                    /* translators: 1: satisfaction metric name, 2: population metric name, 3: configured name for cities. */
                    esc_html__('%1$s needs to be higher than %2$s to ensure growth of our bases (%3$s)', 'wp-rpg'),
                    '<b>' . $configObject->getMetricSatisfactionName(true) . '</b>',
                    '<b>' . $configObject->getMetricPopulationName(true) . '</b>',
                    $configObject->getConfigCitiesName(true)
                );
            ?>
        </li>
        <li><?php echo esc_html__('The growth factor is calculated as follows', 'wp-rpg');?>:<br/>
            <ul>
                <li>
                    <b>-1</b> <?php echo esc_html__('if', 'wp-rpg');?>
                    <b><?php echo $configObject->getMetricSatisfactionName(true);?></b> = <b>0</b>
                </li>
                <li>
                    <b>+0</b> <?php echo esc_html__('if', 'wp-rpg');?>
                    <b><?php echo $configObject->getMetricSatisfactionName(true);?></b> = <b><?php echo $configObject->getMetricPopulationName(true);?></b>
                </li>
                <li>
                    <b>+1</b> <?php echo esc_html__('if', 'wp-rpg');?>
                    <b><?php echo $configObject->getMetricSatisfactionName(true);?></b> = <b>2 &times; <?php echo $configObject->getMetricPopulationName(true);?></b>
                </li>
                <li>
                    <b>+2</b> <?php echo esc_html__('if', 'wp-rpg');?>
                    <b><?php echo $configObject->getMetricSatisfactionName(true);?></b> &gt;= <b>3 &times; <?php echo $configObject->getMetricPopulationName(true);?></b>
                </li>
            </ul>
        </li>
        <li>
            <?php
                echo sprintf(
                    /* translators: %s: metropolis symbol. */
                    esc_html__('Metropolises are marked with "%s"', 'wp-rpg'),
                    '<b>' . Stephino_Rpg_Renderer_Ajax_Html::SYMBOL_CAPITAL . '</b>'
                );
            ?>
        </li>
        <?php if ($configObject->getCapitalSatisfactionBonus() > 0):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: satisfaction metric name, 2: bonus percentage. */
                        esc_html__('Metropolises get a %1$s boost of %2$s', 'wp-rpg'),
                        '<b>' . $configObject->getMetricSatisfactionName(true) . '</b>',
                        '<b>' . $configObject->getCapitalSatisfactionBonus() . '</b>%'
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getInitialUserResourceGold() || $configObject->getInitialUserResourceGem() || $configObject->getInitialUserResourceResearch()):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: %s: configured name for a city. */
                        esc_html__('Players get the following resources with their first base (%s)', 'wp-rpg'),
                        $configObject->getConfigCityName()
                    );
                ?>:
                <ul>
                    <?php if ($configObject->getInitialUserResourceGold() > 0):?>
                        <li><b><?php echo $configObject->getInitialUserResourceGold();?></b> <?php echo $configObject->getResourceGoldName(true);?></li>
                    <?php endif;?>
                    <?php if ($configObject->getInitialUserResourceGem() > 0):?>
                        <li><b><?php echo $configObject->getInitialUserResourceGem();?></b> <?php echo $configObject->getResourceGemName(true);?></li>
                    <?php endif;?>
                    <?php if ($configObject->getInitialUserResourceResearch() > 0):?>
                        <li><b><?php echo $configObject->getInitialUserResourceResearch();?></b> <?php echo $configObject->getResourceResearchName(true);?></li>
                    <?php endif;?>
                </ul>
            </li>
        <?php endif;?>
        <?php if ($configObject->getGemToGoldRatio() > 0):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: amount and name of the gem resource, 2: amount and name of the gold resource. */
                        esc_html__('Players can trade %1$s for %2$s', 'wp-rpg'),
                        '<b>' . number_format(1, 2) . '</b> ' . $configObject->getResourceGemName(true),
                        '<b>' . number_format($configObject->getGemToGoldRatio(), 2) . '</b> ' . $configObject->getResourceGoldName(true)
                    );
                ?>
            </li>
        <?php endif;?>
        <?php if ($configObject->getGemToResearchRatio() > 0):?>
            <li>
                <?php 
                    echo sprintf(
                        /* translators: 1: amount and name of the gem resource, 2: amount and name of the research resource. */
                        esc_html__('Players can trade %1$s for %2$s', 'wp-rpg'),
                        '<b>' . number_format(1, 2) . '</b> ' . $configObject->getResourceGemName(true),
                        '<b>' . number_format($configObject->getGemToResearchRatio(), 2) . '</b> ' . $configObject->getResourceResearchName(true)
                    );
                ?>
            </li>
        <?php endif;?>
        <li>
            <?php echo esc_html__('Maximum queues', 'wp-rpg');?>:
            <ul>
                <li>
                    <?php 
                        echo sprintf(
                            /* translators: 1: configured name for buildings, 2: configured name for a city. */
                            esc_html__('%1$s - Queues per %2$s', 'wp-rpg'),
                            '<b>' . $configObject->getConfigBuildingsName(true) . '</b>',
                            $configObject->getConfigCityName(true)
                        );
                    ?>: <b><?php echo $configObject->getMaxQueueBuildings();?></b>
                </li>
                <li>
                    <?php 
                        echo sprintf(
                            /* translators: 1: configured names for units and ships, 2: configured name for a city. */
                            esc_html__('%1$s - Queues per %2$s', 'wp-rpg'),
                            '<b>' . $configObject->getConfigUnitsName(true) . '/' . $configObject->getConfigShipsName(true) . '</b>',
                            $configObject->getConfigCityName(true)
                        );
                    ?>: <b><?php echo $configObject->getMaxQueueEntities();?></b>
                </li>
                <li>
                    <?php 
                        echo sprintf(
                            /* translators: 1: configured name for research fields, 2: configured name for cities. */
                            esc_html__('%1$s - Queues in %2$s (total)', 'wp-rpg'),
                            '<b>' . $configObject->getConfigResearchFieldsName(true) . '</b>',
                            $configObject->getConfigCitiesName(true)
                        );
                    ?>: <b><?php echo $configObject->getMaxQueueResearchFields();?></b>
                </li>
            </ul>
        </li>
    </ul>
</div>