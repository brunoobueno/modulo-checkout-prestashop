<?php
/**
 * AOPC - Alquimia One Page Checkout
 * Módulo de checkout simplificado para PrestaShop 1.7.8.9
 * 
 * @author Alquimia Indústria
 * @version 1.0.0
 * @license MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class Aopc extends Module
{
    public function __construct()
    {
        $this->name = 'aopc';
        $this->tab = 'checkout';
        $this->version = '1.0.0';
        $this->author = 'Alquimia Indústria';
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => '1.7.99.99'
        ];
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('AOPC - Alquimia One Page Checkout');
        $this->description = $this->l('Checkout simplificado em uma página, otimizado para conversão.');
        $this->confirmUninstall = $this->l('Tem certeza que deseja desinstalar o AOPC?');
    }

    /**
     * Instalação do módulo
     */
    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader')
            && $this->registerHook('moduleRoutes')
            && $this->registerHook('actionFrontControllerSetMedia')
            && Configuration::updateValue('AOPC_ENABLED', 1)
            && Configuration::updateValue('AOPC_GUEST_CHECKOUT', 1)
            && Configuration::updateValue('AOPC_CEP_API', 'viacep');
    }

    /**
     * Desinstalação do módulo
     */
    public function uninstall()
    {
        return parent::uninstall()
            && Configuration::deleteByName('AOPC_ENABLED')
            && Configuration::deleteByName('AOPC_GUEST_CHECKOUT')
            && Configuration::deleteByName('AOPC_CEP_API');
    }

    /**
     * Configuração do módulo no admin
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitAopcConfig')) {
            Configuration::updateValue('AOPC_ENABLED', (int) Tools::getValue('AOPC_ENABLED'));
            Configuration::updateValue('AOPC_GUEST_CHECKOUT', (int) Tools::getValue('AOPC_GUEST_CHECKOUT'));
            Configuration::updateValue('AOPC_CEP_API', Tools::getValue('AOPC_CEP_API'));
            $output .= $this->displayConfirmation($this->l('Configurações salvas com sucesso!'));
        }

        return $output . $this->renderForm();
    }

    /**
     * Renderiza formulário de configuração
     */
    protected function renderForm()
    {
        $fields_form = [
            'form' => [
                'legend' => [
                    'title' => $this->l('Configurações do AOPC'),
                    'icon' => 'icon-cogs'
                ],
                'input' => [
                    [
                        'type' => 'switch',
                        'label' => $this->l('Ativar AOPC'),
                        'name' => 'AOPC_ENABLED',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Sim')],
                            ['id' => 'active_off', 'value' => 0, 'label' => $this->l('Não')]
                        ],
                        'desc' => $this->l('Ativa o checkout personalizado AOPC.')
                    ],
                    [
                        'type' => 'switch',
                        'label' => $this->l('Checkout como Convidado'),
                        'name' => 'AOPC_GUEST_CHECKOUT',
                        'is_bool' => true,
                        'values' => [
                            ['id' => 'guest_on', 'value' => 1, 'label' => $this->l('Sim')],
                            ['id' => 'guest_off', 'value' => 0, 'label' => $this->l('Não')]
                        ],
                        'desc' => $this->l('Permite finalizar compra sem criar conta.')
                    ],
                    [
                        'type' => 'select',
                        'label' => $this->l('API de CEP'),
                        'name' => 'AOPC_CEP_API',
                        'options' => [
                            'query' => [
                                ['id' => 'viacep', 'name' => 'ViaCEP (Gratuito)'],
                                ['id' => 'correios', 'name' => 'Correios'],
                            ],
                            'id' => 'id',
                            'name' => 'name'
                        ],
                        'desc' => $this->l('Selecione a API para consulta de CEP.')
                    ],
                ],
                'submit' => [
                    'title' => $this->l('Salvar'),
                    'class' => 'btn btn-default pull-right'
                ]
            ]
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $this->name;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') ? Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG') : 0;
        $helper->title = $this->displayName;
        $helper->submit_action = 'submitAopcConfig';

        $helper->fields_value['AOPC_ENABLED'] = Configuration::get('AOPC_ENABLED');
        $helper->fields_value['AOPC_GUEST_CHECKOUT'] = Configuration::get('AOPC_GUEST_CHECKOUT');
        $helper->fields_value['AOPC_CEP_API'] = Configuration::get('AOPC_CEP_API');

        return $helper->generateForm([$fields_form]);
    }

    /**
     * Hook para rotas customizadas
     */
    public function hookModuleRoutes($params)
    {
        return [
            'module-aopc-checkout' => [
                'controller' => 'checkout',
                'rule' => 'finalizar-compra',
                'keywords' => [],
                'params' => [
                    'fc' => 'module',
                    'module' => 'aopc'
                ]
            ],
            'module-aopc-ajax' => [
                'controller' => 'ajax',
                'rule' => 'aopc-ajax',
                'keywords' => [],
                'params' => [
                    'fc' => 'module',
                    'module' => 'aopc'
                ]
            ],
            'module-aopc-payment' => [
                'controller' => 'payment',
                'rule' => 'aopc-pagamento',
                'keywords' => [],
                'params' => [
                    'fc' => 'module',
                    'module' => 'aopc'
                ]
            ]
        ];
    }

    /**
     * Hook para adicionar CSS/JS no header
     */
    public function hookDisplayHeader($params)
    {
        if (!Configuration::get('AOPC_ENABLED')) {
            return;
        }

        // Redireciona checkout padrão para AOPC
        // Mas NÃO redireciona se veio da página de pagamento do AOPC
        $controller = Tools::getValue('controller');
        $module = Tools::getValue('module');
        
        // Se está no controller de pagamento do AOPC, não redireciona
        if ($module === 'aopc' && $controller === 'payment') {
            return;
        }
        
        // Redireciona checkout padrão para AOPC
        if ($controller === 'order' || $controller === 'orderopc') {
            Tools::redirect($this->context->link->getModuleLink('aopc', 'checkout'));
        }
    }

    /**
     * Hook para adicionar assets
     */
    public function hookActionFrontControllerSetMedia($params)
    {
        $controller = Tools::getValue('controller');
        
        if ($controller === 'checkout' && Tools::getValue('module') === 'aopc') {
            // CSS crítico inline para carregamento rápido
            $this->context->controller->registerStylesheet(
                'aopc-styles',
                'modules/' . $this->name . '/views/css/aopc.css',
                ['media' => 'all', 'priority' => 100]
            );

            // JS com defer para não bloquear renderização
            $this->context->controller->registerJavascript(
                'aopc-scripts',
                'modules/' . $this->name . '/views/js/aopc.js',
                ['position' => 'bottom', 'priority' => 100, 'attribute' => 'defer']
            );
        }
    }

    /**
     * Verifica se módulo Frenet está instalado e ativo
     */
    public static function isFrenetAvailable()
    {
        return Module::isInstalled('fraborgesfrenet') && Module::isEnabled('fraborgesfrenet');
    }

    /**
     * Verifica se módulo PagBank está instalado e ativo
     */
    public static function isPagBankAvailable()
    {
        $pagbankModules = ['pagseguro', 'pagbank', 'pagseguropro'];
        foreach ($pagbankModules as $mod) {
            if (Module::isInstalled($mod) && Module::isEnabled($mod)) {
                return $mod;
            }
        }
        return false;
    }

    /**
     * Retorna URL do checkout AOPC
     */
    public function getCheckoutUrl()
    {
        return $this->context->link->getModuleLink('aopc', 'checkout');
    }
}
