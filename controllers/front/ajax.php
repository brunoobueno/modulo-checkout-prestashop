<?php
/**
 * AOPC - Controller AJAX
 * Processa todas as requisicoes assincronas do checkout
 * @author Alquimia Industria
 */

class AopcAjaxModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $ajax = true;

    public function initContent()
    {
        $this->ajax = true;
        parent::initContent();
        
        $action = Tools::getValue('action');
        
        if ($action == 'getCep') {
            $this->processGetCep();
        } elseif ($action == 'getShipping') {
            $this->processGetShipping();
        } elseif ($action == 'saveCustomer') {
            $this->processSaveCustomer();
        } elseif ($action == 'saveAddress') {
            $this->processSaveAddress();
        } elseif ($action == 'selectShipping') {
            $this->processSelectShipping();
        } elseif ($action == 'getPaymentMethods') {
            $this->processGetPaymentMethods();
        } elseif ($action == 'placeOrder') {
            $this->processPlaceOrder();
        } else {
            $this->jsonOutput(array('success' => false, 'error' => 'Acao invalida'));
        }
    }

    private function jsonOutput($data)
    {
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($data));
    }

    /**
     * Consulta CEP via ViaCEP
     */
    private function processGetCep()
    {
        $cep = Tools::getValue('cep');
        $cep = preg_replace('/[^0-9]/', '', $cep);

        if (Tools::strlen($cep) != 8) {
            $this->jsonOutput(array('success' => false, 'error' => 'CEP invalido'));
            return;
        }

        $url = 'https://viacep.com.br/ws/' . $cep . '/json/';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode != 200 || !$response) {
            $this->jsonOutput(array('success' => false, 'error' => 'Erro ao consultar ViaCEP'));
            return;
        }

        $data = json_decode($response, true);

        if (!$data || isset($data['erro'])) {
            $this->jsonOutput(array('success' => false, 'error' => 'CEP nao encontrado'));
            return;
        }

        $uf = isset($data['uf']) ? $data['uf'] : '';
        $stateId = $this->getStateIdByUf($uf);

        $result = array(
            'cep' => isset($data['cep']) ? $data['cep'] : $cep,
            'street' => isset($data['logradouro']) ? $data['logradouro'] : '',
            'neighborhood' => isset($data['bairro']) ? $data['bairro'] : '',
            'city' => isset($data['localidade']) ? $data['localidade'] : '',
            'state' => $uf,
            'state_id' => $stateId
        );

        $this->jsonOutput(array('success' => true, 'data' => $result));
    }

    /**
     * Busca metodos de frete
     */
    private function processGetShipping()
    {
        $cart = $this->context->cart;
        $cep = preg_replace('/[^0-9]/', '', Tools::getValue('cep'));

        if (!$cart->id || Tools::strlen($cep) != 8) {
            $this->jsonOutput(array('success' => false, 'error' => 'Dados invalidos'));
            return;
        }

        $addressId = $this->getOrCreateTempAddress($cep);
        
        if (!$addressId) {
            $this->jsonOutput(array('success' => false, 'error' => 'Erro ao processar endereco'));
            return;
        }

        $cart->id_address_delivery = $addressId;
        $cart->id_address_invoice = $addressId;
        $cart->update();

        $deliveryOptions = $cart->getDeliveryOptionList();
        $shippingMethods = array();

        if (!empty($deliveryOptions)) {
            foreach ($deliveryOptions as $addressDelivery) {
                foreach ($addressDelivery as $key => $option) {
                    foreach ($option['carrier_list'] as $carrierId => $carrierData) {
                        $carrier = new Carrier($carrierId);
                        
                        if (!$carrier->active) {
                            continue;
                        }

                        $shippingCost = $cart->getPackageShippingCost($carrierId, true, null, null, $addressId);
                        $delay = isset($carrier->delay[$this->context->language->id]) ? $carrier->delay[$this->context->language->id] : '';

                        $shippingMethods[] = array(
                            'id' => $carrierId,
                            'key' => $key,
                            'name' => $carrier->name,
                            'delay' => $delay,
                            'price' => $shippingCost,
                            'price_formatted' => Tools::displayPrice($shippingCost),
                            'is_free' => ($shippingCost == 0)
                        );
                    }
                }
            }
        }

        $this->jsonOutput(array(
            'success' => true,
            'data' => $shippingMethods,
            'address_id' => $addressId
        ));
    }

    /**
     * Salva dados do cliente
     */
    private function processSaveCustomer()
    {
        $firstname = trim(Tools::getValue('firstname'));
        $email = trim(Tools::getValue('email'));

        if (empty($firstname) || empty($email)) {
            $this->jsonOutput(array('success' => false, 'error' => 'Nome e email sao obrigatorios'));
            return;
        }

        if (!Validate::isEmail($email)) {
            $this->jsonOutput(array('success' => false, 'error' => 'Email invalido'));
            return;
        }

        $nameParts = explode(' ', $firstname, 2);
        $firstName = $nameParts[0];
        $lastName = isset($nameParts[1]) ? $nameParts[1] : $firstName;

        $existingCustomer = Customer::getCustomersByEmail($email);

        if (!empty($existingCustomer)) {
            $customer = new Customer($existingCustomer[0]['id_customer']);
            
            $this->context->customer = $customer;
            $this->context->cart->id_customer = $customer->id;
            $this->context->cart->secure_key = $customer->secure_key;
            $this->context->cart->update();

            $this->jsonOutput(array(
                'success' => true,
                'customer_id' => $customer->id,
                'is_new' => false
            ));
            return;
        }

        $customer = new Customer();
        $customer->firstname = $firstName;
        $customer->lastname = $lastName;
        $customer->email = $email;
        $customer->passwd = Tools::hash(Tools::passwdGen(8));
        $customer->is_guest = 1;
        $customer->active = 1;
        $customer->id_default_group = (int) Configuration::get('PS_GUEST_GROUP');

        if (!$customer->add()) {
            $this->jsonOutput(array('success' => false, 'error' => 'Erro ao criar cliente'));
            return;
        }

        $this->context->customer = $customer;
        $this->context->cart->id_customer = $customer->id;
        $this->context->cart->secure_key = $customer->secure_key;
        $this->context->cart->update();

        $this->context->cookie->id_customer = $customer->id;
        $this->context->cookie->customer_lastname = $customer->lastname;
        $this->context->cookie->customer_firstname = $customer->firstname;
        $this->context->cookie->email = $customer->email;
        $this->context->cookie->is_guest = $customer->is_guest;
        $this->context->cookie->passwd = $customer->passwd;
        $this->context->cookie->logged = 1;

        $this->jsonOutput(array(
            'success' => true,
            'customer_id' => $customer->id,
            'is_new' => true
        ));
    }

    /**
     * Salva endereco completo
     */
    private function processSaveAddress()
    {
        $cart = $this->context->cart;
        $customer = $this->context->customer;

        $cep = preg_replace('/[^0-9]/', '', Tools::getValue('cep'));
        $street = trim(Tools::getValue('street'));
        $number = trim(Tools::getValue('number'));
        $neighborhood = trim(Tools::getValue('neighborhood'));
        $city = trim(Tools::getValue('city'));
        $stateId = (int) Tools::getValue('state_id');
        $complement = trim(Tools::getValue('complement'));

        if (empty($cep) || empty($street) || empty($number) || empty($city) || !$stateId) {
            $this->jsonOutput(array('success' => false, 'error' => 'Preencha todos os campos obrigatorios'));
            return;
        }

        if (!$customer->id) {
            $this->jsonOutput(array('success' => false, 'error' => 'Cliente nao identificado'));
            return;
        }

        $addressId = (int) Tools::getValue('address_id');
        
        if ($addressId) {
            $address = new Address($addressId);
            if (!Validate::isLoadedObject($address) || $address->id_customer != $customer->id) {
                $address = new Address();
            }
        } else {
            $address = new Address();
        }

        $address->id_customer = $customer->id;
        $address->id_country = (int) Country::getByIso('BR');
        $address->id_state = $stateId;
        $address->alias = 'Endereco de entrega';
        $address->firstname = $customer->firstname;
        $address->lastname = $customer->lastname;
        $address->address1 = $street . ', ' . $number;
        $address->address2 = $complement;
        $address->postcode = $cep;
        $address->city = $city;
        $address->other = $neighborhood;
        $address->phone = Tools::getValue('phone');

        if ($address->id) {
            $result = $address->update();
        } else {
            $result = $address->add();
        }

        if (!$result) {
            $this->jsonOutput(array('success' => false, 'error' => 'Erro ao salvar endereco'));
            return;
        }

        $cart->id_address_delivery = $address->id;
        $cart->id_address_invoice = $address->id;
        $cart->update();
        $cart->setNoMultishipping();

        $this->jsonOutput(array(
            'success' => true,
            'address_id' => $address->id
        ));
    }

    /**
     * Seleciona metodo de frete
     */
    private function processSelectShipping()
    {
        $cart = $this->context->cart;
        $carrierId = (int) Tools::getValue('carrier_id');
        $deliveryKey = Tools::getValue('delivery_key');

        if (!$carrierId) {
            $this->jsonOutput(array('success' => false, 'error' => 'Selecione um metodo de envio'));
            return;
        }

        $deliveryOption = array();
        $deliveryOption[$cart->id_address_delivery] = $deliveryKey ? $deliveryKey : $carrierId . ',';
        
        $cart->setDeliveryOption($deliveryOption);
        $cart->update();

        $cartSummary = $cart->getSummaryDetails();

        $this->jsonOutput(array(
            'success' => true,
            'totals' => array(
                'subtotal' => Tools::displayPrice($cartSummary['total_products_wt']),
                'shipping' => Tools::displayPrice($cartSummary['total_shipping']),
                'discount' => Tools::displayPrice($cartSummary['total_discounts']),
                'total' => Tools::displayPrice($cartSummary['total_price'])
            )
        ));
    }

    /**
     * Busca metodos de pagamento - redireciona para pagina de pagamento AOPC
     */
    private function processGetPaymentMethods()
    {
        // Gera URL para a pagina de pagamento do AOPC
        $paymentUrl = $this->context->link->getModuleLink('aopc', 'payment', array(), true);
        
        $this->jsonOutput(array(
            'success' => true,
            'type' => 'redirect',
            'url' => $paymentUrl
        ));
    }

    /**
     * Finaliza pedido - redireciona para checkout padrao do PrestaShop
     */
    private function processPlaceOrder()
    {
        $cart = $this->context->cart;
        $customer = $this->context->customer;

        if (!$cart->id || $cart->nbProducts() < 1) {
            $this->jsonOutput(array('success' => false, 'error' => 'Carrinho vazio'));
            return;
        }

        if (!$customer->id) {
            $this->jsonOutput(array('success' => false, 'error' => 'Cliente nao identificado'));
            return;
        }

        if (!$cart->id_address_delivery) {
            $this->jsonOutput(array('success' => false, 'error' => 'Endereco nao definido'));
            return;
        }

        $deliveryOption = $cart->getDeliveryOption();
        if (empty($deliveryOption)) {
            $this->jsonOutput(array('success' => false, 'error' => 'Selecione o metodo de envio'));
            return;
        }

        // Aceita termos automaticamente
        $this->context->cookie->checkedTOS = 1;

        // Redireciona para o checkout padrao do PrestaShop na etapa de pagamento
        // Isso permite que o PagBank (checkout transparente) funcione corretamente
        $paymentUrl = $this->context->link->getPageLink('order', true, null, 'step=3');

        $this->jsonOutput(array(
            'success' => true,
            'redirect' => $paymentUrl
        ));
    }

    /**
     * Cria endereco temporario para calculo de frete
     */
    private function getOrCreateTempAddress($cep)
    {
        $cart = $this->context->cart;
        $customerId = $cart->id_customer ? $cart->id_customer : 0;

        if ($cart->id_address_delivery) {
            $address = new Address($cart->id_address_delivery);
            if (Validate::isLoadedObject($address)) {
                $address->postcode = $cep;
                $address->update();
                return $address->id;
            }
        }

        $cepData = $this->fetchCepData($cep);

        $address = new Address();
        $address->id_customer = $customerId;
        $address->id_country = (int) Country::getByIso('BR');
        $address->id_state = isset($cepData['state_id']) ? $cepData['state_id'] : 0;
        $address->alias = 'Endereco temporario';
        $address->firstname = $customerId ? $this->context->customer->firstname : 'Cliente';
        $address->lastname = $customerId ? $this->context->customer->lastname : 'AOPC';
        $address->address1 = isset($cepData['street']) ? $cepData['street'] : 'A definir';
        $address->postcode = $cep;
        $address->city = isset($cepData['city']) ? $cepData['city'] : 'A definir';
        $address->other = isset($cepData['neighborhood']) ? $cepData['neighborhood'] : '';

        if (!$address->add()) {
            return false;
        }

        return $address->id;
    }

    /**
     * Busca dados do CEP
     */
    private function fetchCepData($cep)
    {
        $url = 'https://viacep.com.br/ws/' . $cep . '/json/';
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $response = curl_exec($ch);
        curl_close($ch);

        if (!$response) {
            return array();
        }

        $data = json_decode($response, true);

        if (isset($data['erro'])) {
            return array();
        }

        return array(
            'street' => isset($data['logradouro']) ? $data['logradouro'] : '',
            'neighborhood' => isset($data['bairro']) ? $data['bairro'] : '',
            'city' => isset($data['localidade']) ? $data['localidade'] : '',
            'state' => isset($data['uf']) ? $data['uf'] : '',
            'state_id' => $this->getStateIdByUf(isset($data['uf']) ? $data['uf'] : '')
        );
    }

    /**
     * Retorna ID do estado pelo UF
     */
    private function getStateIdByUf($uf)
    {
        if (empty($uf)) {
            return 0;
        }
        
        $countryId = (int) Country::getByIso('BR');
        $states = State::getStatesByIdCountry($countryId);

        foreach ($states as $state) {
            if ($state['iso_code'] == $uf) {
                return (int) $state['id_state'];
            }
        }

        return 0;
    }

    /**
     * Retorna logo do modulo de pagamento
     */
    private function getModuleLogo($moduleName)
    {
        $logoPath = _PS_MODULE_DIR_ . $moduleName . '/logo.png';
        
        if (file_exists($logoPath)) {
            return _MODULE_DIR_ . $moduleName . '/logo.png';
        }

        $logoPath = _PS_MODULE_DIR_ . $moduleName . '/logo.gif';
        if (file_exists($logoPath)) {
            return _MODULE_DIR_ . $moduleName . '/logo.gif';
        }

        return null;
    }
}
