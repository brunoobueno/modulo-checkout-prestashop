<?php
/**
 * AOPC - Controller principal do checkout
 * 
 * @author Alquimia Indústria
 */

class AopcCheckoutModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_column_left = false;
    public $display_column_right = false;

    /**
     * Inicialização do controller
     */
    public function init()
    {
        parent::init();

        // Verifica se módulo está ativo
        if (!Configuration::get('AOPC_ENABLED')) {
            Tools::redirect('index.php?controller=order');
        }

        // Verifica se carrinho existe e tem produtos
        if (!$this->context->cart->id || $this->context->cart->nbProducts() < 1) {
            Tools::redirect('index.php?controller=cart');
        }
    }

    /**
     * Define assets CSS/JS
     */
    public function setMedia()
    {
        parent::setMedia();

        // Remove CSS/JS desnecessários do checkout padrão
        $this->context->controller->removeCSS([
            _THEME_CSS_DIR_ . 'checkout.css'
        ]);

        // CSS crítico - carregamento prioritário
        $this->registerStylesheet(
            'aopc-critical',
            'modules/aopc/views/css/aopc-critical.css',
            ['media' => 'all', 'priority' => 50]
        );

        // CSS principal
        $this->registerStylesheet(
            'aopc-main',
            'modules/aopc/views/css/aopc.css',
            ['media' => 'all', 'priority' => 100]
        );

        // JS principal com defer
        $this->registerJavascript(
            'aopc-main',
            'modules/aopc/views/js/aopc.js',
            ['position' => 'bottom', 'priority' => 100, 'attribute' => 'defer']
        );
    }

    /**
     * Processa dados para o template
     */
    public function initContent()
    {
        parent::initContent();

        $cart = $this->context->cart;
        $customer = $this->context->customer;

        // Dados do carrinho
        $cartProducts = $cart->getProducts(true);
        $cartSummary = $cart->getSummaryDetails();

        // Formata produtos para exibição
        $products = [];
        foreach ($cartProducts as $product) {
            $products[] = [
                'id' => $product['id_product'],
                'id_product_attribute' => $product['id_product_attribute'],
                'name' => $product['name'],
                'quantity' => $product['cart_quantity'],
                'price' => $product['price_wt'],
                'price_formatted' => Tools::displayPrice($product['price_wt']),
                'total' => $product['total_wt'],
                'total_formatted' => Tools::displayPrice($product['total_wt']),
                'image' => $this->getProductImage($product),
                'attributes' => isset($product['attributes']) ? $product['attributes'] : '',
                'reference' => $product['reference']
            ];
        }

        // Totais
        $totals = [
            'subtotal' => $cartSummary['total_products_wt'],
            'subtotal_formatted' => Tools::displayPrice($cartSummary['total_products_wt']),
            'shipping' => $cartSummary['total_shipping'],
            'shipping_formatted' => Tools::displayPrice($cartSummary['total_shipping']),
            'discount' => $cartSummary['total_discounts'],
            'discount_formatted' => Tools::displayPrice($cartSummary['total_discounts']),
            'total' => $cartSummary['total_price'],
            'total_formatted' => Tools::displayPrice($cartSummary['total_price'])
        ];

        // Dados do cliente (se logado)
        $customerData = null;
        $addressData = null;

        if ($customer->isLogged()) {
            $customerData = [
                'id' => $customer->id,
                'firstname' => $customer->firstname,
                'lastname' => $customer->lastname,
                'email' => $customer->email
            ];

            // Busca endereço padrão
            $addresses = $customer->getAddresses($this->context->language->id);
            if (!empty($addresses)) {
                $addr = $addresses[0];
                $addressData = [
                    'id' => $addr['id_address'],
                    'postcode' => $addr['postcode'],
                    'address1' => $addr['address1'],
                    'address2' => $addr['address2'],
                    'city' => $addr['city'],
                    'state' => State::getNameById($addr['id_state']),
                    'id_state' => $addr['id_state'],
                    'neighborhood' => isset($addr['other']) ? $addr['other'] : ''
                ];
            }
        }

        // URLs para AJAX
        $ajaxUrls = [
            'cep' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'getCep']),
            'shipping' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'getShipping']),
            'saveCustomer' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'saveCustomer']),
            'saveAddress' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'saveAddress']),
            'selectShipping' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'selectShipping']),
            'updateCart' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'updateCart']),
            'placeOrder' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'placeOrder']),
            'getPaymentMethods' => $this->context->link->getModuleLink('aopc', 'ajax', ['action' => 'getPaymentMethods'])
        ];

        // Estados brasileiros
        $states = State::getStatesByIdCountry(Country::getByIso('BR'));

        // Verifica módulos de frete e pagamento
        $frenetAvailable = Aopc::isFrenetAvailable();
        $pagbankModule = Aopc::isPagBankAvailable();

        // Assign para template
        $this->context->smarty->assign([
            'aopc_products' => $products,
            'aopc_totals' => $totals,
            'aopc_customer' => $customerData,
            'aopc_address' => $addressData,
            'aopc_ajax_urls' => $ajaxUrls,
            'aopc_states' => $states,
            'aopc_cart_id' => $cart->id,
            'aopc_token' => Tools::getToken(false),
            'aopc_frenet_available' => $frenetAvailable,
            'aopc_pagbank_module' => $pagbankModule,
            'aopc_currency' => $this->context->currency,
            'aopc_is_logged' => $customer->isLogged(),
            'aopc_guest_allowed' => Configuration::get('AOPC_GUEST_CHECKOUT')
        ]);

        $this->setTemplate('module:aopc/views/templates/front/checkout.tpl');
    }

    /**
     * Retorna URL da imagem do produto
     */
    private function getProductImage($product)
    {
        $image = Image::getCover($product['id_product']);
        if ($image) {
            return $this->context->link->getImageLink(
                $product['link_rewrite'],
                $image['id_image'],
                ImageType::getFormattedName('small')
            );
        }
        return _THEME_PROD_DIR_ . 'default.jpg';
    }
}
