<?php
/**
 * AOPC - Controller de Pagamento Transparente
 * Renderiza o formulario do PagBank diretamente no AOPC
 * @author Alquimia Industria
 */

class AopcPaymentModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;
    public $display_column_right = false;

    public function init()
    {
        parent::init();
        
        $cart = $this->context->cart;
        
        // Verifica se tem carrinho
        if (!$cart || !$cart->id) {
            Tools::redirect('index.php?controller=cart');
            return;
        }
        
        // Verifica se tem endereco
        if (!$cart->id_address_delivery) {
            Tools::redirect($this->context->link->getModuleLink('aopc', 'checkout'));
            return;
        }
        
        // Aceita termos automaticamente
        $this->context->cookie->checkedTOS = 1;
        $this->context->cookie->write();
    }
    
    public function setMedia()
    {
        parent::setMedia();
        
        // Carrega CSS e JS do PagBank manualmente
        $this->registerStylesheet(
            'pagbank-css',
            'modules/pagbank/css/pagbank.css',
            array('media' => 'all', 'priority' => 150)
        );
        
        $this->registerStylesheet(
            'google-font',
            'https://fonts.googleapis.com/css2?family=Inconsolata:wght@400;700&display=swap',
            array('server' => 'remote', 'media' => 'all', 'priority' => 150)
        );
        
        $this->addJqueryPlugin('fancybox');
        
        $this->registerJavascript(
            'pagbank-mascara',
            'modules/pagbank/js/mascara.js',
            array('position' => 'bottom', 'priority' => 150)
        );
        
        $this->registerJavascript(
            'pagbank-clipboard',
            'modules/pagbank/js/clipboard.min.js',
            array('position' => 'bottom', 'priority' => 150)
        );
        
        $this->registerJavascript(
            'pagbank-purify',
            'modules/pagbank/js/purify.min.js',
            array('position' => 'bottom', 'priority' => 150)
        );
        
        $this->registerJavascript(
            'pagbank-min',
            'https://assets.pagseguro.com.br/checkout-sdk-js/rc/dist/browser/pagseguro.min.js',
            array('server' => 'remote', 'position' => 'bottom', 'priority' => 150)
        );
        
        $this->registerJavascript(
            'pagbank-js',
            'modules/pagbank/js/pagbank.js',
            array('position' => 'bottom', 'priority' => 150)
        );
    }

    public function initContent()
    {
        parent::initContent();
        
        $cart = $this->context->cart;
        
        // Calcula totais
        $total = 'R$ 0,00';
        $subtotal = 'R$ 0,00';
        $shipping = 'R$ 0,00';
        
        try {
            $cartSummary = $cart->getSummaryDetails();
            $total = Tools::displayPrice($cartSummary['total_price']);
            $subtotal = Tools::displayPrice($cartSummary['total_products_wt']);
            $shipping = Tools::displayPrice($cartSummary['total_shipping']);
        } catch (Exception $e) {
            // Ignora erro
        }
        
        // Busca opcoes de pagamento via hook
        $paymentOptionsList = array();
        try {
            $rawOptions = Hook::exec('paymentOptions', array('cart' => $cart), null, true);
            
            if (is_array($rawOptions)) {
                foreach ($rawOptions as $moduleName => $options) {
                    if (is_array($options)) {
                        foreach ($options as $option) {
                            if (is_object($option)) {
                                $optionData = array(
                                    'module' => $moduleName,
                                    'call_to_action' => method_exists($option, 'getCallToActionText') ? $option->getCallToActionText() : 'Pagar',
                                    'logo' => method_exists($option, 'getLogo') ? $option->getLogo() : '',
                                    'action' => method_exists($option, 'getAction') ? $option->getAction() : '',
                                    'form' => method_exists($option, 'getForm') ? $option->getForm() : '',
                                    'additional_info' => method_exists($option, 'getAdditionalInformation') ? $option->getAdditionalInformation() : ''
                                );
                                $paymentOptionsList[] = $optionData;
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            // Ignora erro
        }
        
        // Executa hook displayPaymentTop para carregar JS/CSS do PagBank
        $paymentTop = Hook::exec('displayPaymentTop', array('cart' => $cart));
        
        // Busca dados do cliente e endereco para pre-preencher formularios do PagBank
        $customerData = array();
        $addressData = array();
        
        try {
            $customer = $this->context->customer;
            if ($customer && $customer->id) {
                $customerData = array(
                    'firstname' => $customer->firstname,
                    'lastname' => $customer->lastname,
                    'email' => $customer->email
                );
            }
            
            if ($cart->id_address_delivery) {
                $address = new Address($cart->id_address_delivery);
                if (Validate::isLoadedObject($address)) {
                    $state = new State($address->id_state);
                    $addressData = array(
                        'address1' => $address->address1,
                        'address2' => $address->address2,
                        'postcode' => $address->postcode,
                        'city' => $address->city,
                        'state_iso' => $state->iso_code,
                        'phone' => $address->phone ? $address->phone : $address->phone_mobile,
                        'other' => $address->other
                    );
                }
            }
        } catch (Exception $e) {
            // Ignora erro
        }
        
        // Variaveis para o template
        $this->context->smarty->assign(array(
            'aopc_total' => $total,
            'aopc_subtotal' => $subtotal,
            'aopc_shipping' => $shipping,
            'aopc_payment_page' => true,
            'payment_options_list' => $paymentOptionsList,
            'payment_top_html' => $paymentTop,
            'aopc_customer' => $customerData,
            'aopc_address' => $addressData
        ));
        
        $this->setTemplate('module:aopc/views/templates/front/payment.tpl');
    }
}
