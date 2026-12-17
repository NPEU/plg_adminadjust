<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.AdminAdjust
 *
 * @copyright   Copyright (C) NPEU 2023.
 * @license     MIT License; see LICENSE.md
 */

namespace NPEU\Plugin\System\AdminAdjust\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\User\LoginFailureEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;


/**
 * Tweaks to core admin screens.
 */
class AdminAdjust extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    /**
     * An internal flag whether plugin should listen any event.
     *
     * @var bool
     *
     * @since   4.3.0
     */
    protected static $enabled = false;


    /**
     * Constructor
     *
     */
    public function __construct($subject, array $config = [], bool $enabled = true)
    {
        // The above enabled parameter was taken from teh Guided Tour plugin but it ir always seems
        // to be false so I'm not sure where this param is passed from. Overriding it for now.
        $enabled = true;


        #$this->loadLanguage();
        $this->autoloadLanguage = $enabled;
        self::$enabled          = $enabled;

        parent::__construct($subject, $config);
    }

    /**
     * function for getSubscribedEvents : new Joomla 4 feature
     *
     * @return array
     *
     * @since   4.3.0
     */
    public static function getSubscribedEvents(): array
    {
        return self::$enabled ? [
            'onAfterRender'        => 'onAfterRender',
            'onBeforeRender'       => 'onBeforeRender',
            'onContentPrepareForm' => 'onContentPrepareForm',
            'onUserLoginFailure'   => 'logUnknownUsername',
        ] : [];
    }


    /**
     * Replace strings in the body.
     */
    public function onAfterRender(Event $event): void
    {
        // Note this should be in it's own plugin, really.
        $app = Factory::getApplication();

        // Only in admin:
        // I don't think this is necessary anymore (DEC 2023)
        /*if ($app->isClient('administrator')) {
            // New password fields should now use 'new-password' instead of 'off' for autocomplete.
            // Get the response body.
            $body = $app->getBody();

            #$app->setBody(preg_replace('#(<input.*?type="password".*?)autocomplete="off"#s', '$1autocomplete="new-password"', $body));
            #$app->setBody(str_replace('autocomplete="off" class="validate-password"', 'autocomplete="new-password" class="validate-password"', $body));
        }*/

        // Only in site:
        if ($app->isClient('site')) {
            // Replace all absolute local URLs with the correct ones:
            if ($_SERVER['SERVER_NAME'] != 'www.npeu.ox.ac.uk') {
                // Get the response body.
                $body = $app->getBody();
                $app->setBody(str_replace('https://www.npeu.ox.ac.uk', 'https://' . $_SERVER['SERVER_NAME'], $body));
            }
        }
    }

    /**
     * Add CSS and JS.
     */
    public function onBeforeRender(Event $event): void
    {
        $app = Factory::getApplication();
        if (!$app->isClient('administrator')) {
            return; // Only run in admin
        }

        $document = Factory::getDocument();
        if ($document) {
            $wa = $document->getWebAssetManager();
            $wa->registerAndUseStyle('plg_adminadjust.style', 'plugins/system/adminadjust/assets/css/admin-adjust.css');
        }

        #$document->addStyleSheet('/plugins/system/adminadjust/assets/css/admin-adjust.min.css');
        #$document->addStyleSheet('/plugins/system/adminadjust/assets/css/admin-adjust.css');
        #document->addStyleSheet('https://cdn.jsdelivr.net/npm/webui-popover@1.2.18/dist/jquery.webui-popover.min.css');
        #$document->addScript('https://cdn.jsdelivr.net/npm/webui-popover@1.2.18/dist/jquery.webui-popover.min.js');
        #$document->addScript(' https://cdnjs.cloudflare.com/ajax/libs/showdown/1.9.0/showdown.min.js');
        #$document->addScript('/plugins/system/adminadjust/assets/js/admin-adjust.js');
    }

    /**
     * Prepare form and add my field.
     *
     * @param   Form  $form  The form to be altered.
     * @param   mixed  $data  The associated data for the form.
     *
     * @return  boolean
     *
     * @since   <your version>
     */
    public function onContentPrepareForm(Event $event): void
    {
        [$form, $data] = array_values($event->getArguments());

        if (!$form instanceof \Joomla\CMS\Form\Form) {
            return;
        }

        $app    = Factory::getApplication();
        $option = $app->input->get('option');

        // Force mod_custom to use CodeMirror - it's more useful for a custom module.
        // Ones that need a WYSIWYG should use the NPEU Text module.
        /*if ($form->getName() === 'com_modules.module') {

            // Fallback check to determine module type from either existing data or the URL query string
            $moduleType = $data->module ?? \Joomla\CMS\Factory::getApplication()->getInput()->get('type', '');

            // Target only Custom Modules (mod_custom)
            if ($moduleType === 'mod_custom') {
                // Force the XML form field attribute 'editor' to target 'codemirror' explicitly
                $form->setFieldAttribute('content', 'editor', 'codemirror');
            }
        }*/

        // Configure the content editor for selected module types.
        if ($form->getName() === 'com_modules.module') {

            // Determine module type from existing data or the URL.
            $moduleType = $data->module
                ?? $app->input->get('type', '');

            // Standard Joomla Custom module.
            if ($moduleType === 'mod_custom') {
                $form->setFieldAttribute('content', 'editor', 'codemirror');
            }

            // NPEU modules that store their content in #__modules.content.
            $npeuContentModules = [
                'mod_svg',
                'mod_infographic'
                // Add your other module types here.
            ];

            if (in_array($moduleType, $npeuContentModules, true)) {
                // These make assumption that all NPEU modules need them. If it ever becomes not the
                // case I'll hve to move these to the specific module type blocks.

                $form->setFieldAttribute('content', 'editor', 'codemirror');
                $form->setFieldAttribute('content', 'filter', 'raw');
                $form->setFieldAttribute('content', 'buttons', 'false');
                $form->setFieldAttribute('content', 'required', 'true');

                // Restore the module-specific label and description.
                if ($moduleType === 'mod_svg') {
                    $form->setFieldAttribute(
                        'content',
                        'label',
                        'MOD_SVG_SVG_LABEL'
                    );

                    $form->setFieldAttribute(
                        'content',
                        'description',
                        'MOD_SVG_SVG_DESC'
                    );
                }

                if ($moduleType === 'mod_infographic') {
                    $form->setFieldAttribute(
                        'content',
                        'label',
                        'MOD_INFOGRAPHIC_MARKUP_LABEL'
                    );

                    $form->setFieldAttribute(
                        'content',
                        'description',
                        'MOD_INFOGRAPHIC_MARKUP_DESC'
                    );
                }
            }
        }

        FormHelper::addFormPath(dirname(dirname(__DIR__)) . '/forms');

        switch($option)
        {
            case 'com_menus' :
                if ($app->isClient('administrator') && isset($data->type) && $data->type == 'component') {
                    $form->loadFile('menu_item', false);
                }

                return;

            case 'com_modules' :
                if ($app->isClient('administrator')) {
                    $form->loadFile('module', false);
                }

                return;
        }

        return;
    }


    /**
     * Method to log user login failed action
     *
     * @param   User\LoginFailureEvent $event  The event instance.
     *
     * @return  void
     *
     * @since   3.9.0
     */
    public function logUnknownUsername(LoginFailureEvent $event): void
    {
        $response = $event->getAuthenticationResponse();

        $username = trim((string) ($response['username'] ?? ''));

        if ($username === '') {
            return;
        }

        $db = Factory::getDBO();

        // Check whether this username exists.
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('username') . ' = :username')
            ->bind(':username', $username);

        $db->setQuery($query);

        if ((int) $db->loadResult() > 0) {
            return;
        }

        // Unknown username: record the attempt.
        $app = $this->getApplication();

        $message = [
            'username' => $username,
            'app' => $app->isClient('administrator')
                ? 'administrator'
                : 'site',
            'extension_name' => 'plg_system_adminimprovements',
        ];

        // Write the message using Joomla's Action Log model.
        // Boot Joomla's Action Logs component
        $component = Factory::getApplication()->bootComponent('com_actionlogs');

        // Obtain the administrator Action Log model
        $model = $component->getMVCFactory()->createModel('Actionlog', 'Administrator', ['ignore_request' => true]);

        // Write the log entry
        $model->addLog(
            [$message],
            'PLG_SYSTEM_ADMINADJUST_UNKNOWN_LOGIN',
            'com_users',
            0
        );
    }
}