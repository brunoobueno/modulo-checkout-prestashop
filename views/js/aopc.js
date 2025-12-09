/**
 * AOPC - Alquimia One Page Checkout
 * JavaScript principal - Otimizado para performance
 * 
 * @author Alquimia Indústria
 * @version 1.0.0
 */

(function() {
    'use strict';

    // Configuração global
    const AOPC = window.AOPC || {};
    
    // Cache de elementos DOM
    const DOM = {};
    
    // Estado do checkout
    const state = {
        currentStep: 1,
        cepData: null,
        customerId: null,
        addressId: null,
        selectedShipping: null,
        selectedPayment: null,
        isLoading: false
    };

    /**
     * Inicialização
     */
    function init() {
        cacheDOM();
        bindEvents();
        initMasks();
        
        // Se já tem CEP preenchido, valida
        if (DOM.cepInput && DOM.cepInput.value.length >= 8) {
            validateCep();
        }
    }

    /**
     * Cache de elementos DOM para performance
     */
    function cacheDOM() {
        DOM.checkout = document.getElementById('aopc-checkout');
        DOM.cepInput = document.getElementById('aopc-cep');
        DOM.cepLoader = document.getElementById('aopc-cep-loader');
        DOM.cepError = document.getElementById('aopc-cep-error');
        DOM.btnStep1 = document.getElementById('aopc-btn-step1');
        DOM.btnStep2 = document.getElementById('aopc-btn-step2');
        DOM.btnStep3 = document.getElementById('aopc-btn-step3');
        DOM.btnFinish = document.getElementById('aopc-btn-finish');
        
        // Campos do formulário
        DOM.nameInput = document.getElementById('aopc-name');
        DOM.emailInput = document.getElementById('aopc-email');
        DOM.streetInput = document.getElementById('aopc-street');
        DOM.numberInput = document.getElementById('aopc-number');
        DOM.complementInput = document.getElementById('aopc-complement');
        DOM.neighborhoodInput = document.getElementById('aopc-neighborhood');
        DOM.cityInput = document.getElementById('aopc-city');
        DOM.stateSelect = document.getElementById('aopc-state');
        DOM.addressIdInput = document.getElementById('aopc-address-id');
        
        // Containers
        DOM.shippingList = document.getElementById('aopc-shipping-list');
        DOM.paymentList = document.getElementById('aopc-payment-list');
        DOM.summaryAddress = document.getElementById('aopc-summary-address');
        DOM.summaryAddressText = document.getElementById('aopc-summary-address-text');
        
        // Totais
        DOM.subtotal = document.getElementById('aopc-subtotal');
        DOM.shippingTotal = document.getElementById('aopc-shipping-total');
        DOM.shippingRow = document.getElementById('aopc-shipping-row');
        DOM.total = document.getElementById('aopc-total');
        DOM.mobileTotal = document.getElementById('aopc-mobile-total');
        
        // Progress
        DOM.progressSteps = document.querySelectorAll('.aopc-progress__step');
        DOM.steps = document.querySelectorAll('.aopc-step');
    }

    /**
     * Bindagem de eventos
     */
    function bindEvents() {
        // CEP
        if (DOM.cepInput) {
            DOM.cepInput.addEventListener('input', debounce(handleCepInput, 500));
            DOM.cepInput.addEventListener('blur', validateCep);
        }
        
        // Botões de navegação
        if (DOM.btnStep1) DOM.btnStep1.addEventListener('click', () => goToStep(2));
        if (DOM.btnStep2) DOM.btnStep2.addEventListener('click', handleStep2Submit);
        if (DOM.btnStep3) DOM.btnStep3.addEventListener('click', () => goToStep(4));
        if (DOM.btnFinish) DOM.btnFinish.addEventListener('click', handleFinish);
        
        // Botões voltar
        document.querySelectorAll('[data-prev-step]').forEach(btn => {
            btn.addEventListener('click', function() {
                goToStep(parseInt(this.dataset.prevStep));
            });
        });
        
        // Mobile summary toggle
        const mobileToggle = document.getElementById('aopc-mobile-toggle');
        if (mobileToggle) {
            mobileToggle.addEventListener('click', toggleMobileSummary);
        }
        
        // Validação em tempo real
        if (DOM.emailInput) {
            DOM.emailInput.addEventListener('blur', validateEmail);
        }
    }

    /**
     * Máscaras de input
     */
    function initMasks() {
        if (DOM.cepInput) {
            DOM.cepInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 5) {
                    value = value.substring(0, 5) + '-' + value.substring(5, 8);
                }
                e.target.value = value;
            });
        }
    }

    /**
     * Handler do input de CEP
     */
    function handleCepInput(e) {
        const cep = e.target.value.replace(/\D/g, '');
        
        if (cep.length === 8) {
            validateCep();
        } else {
            DOM.btnStep1.disabled = true;
        }
    }

    /**
     * Valida e busca dados do CEP
     */
    async function validateCep() {
        const cep = DOM.cepInput.value.replace(/\D/g, '');
        
        if (cep.length !== 8) {
            showError(DOM.cepError, 'Digite um CEP válido');
            DOM.btnStep1.disabled = true;
            return;
        }
        
        showLoader(DOM.cepLoader, true);
        hideError(DOM.cepError);
        
        try {
            const response = await fetch(`${AOPC.urls.cep}&cep=${cep}`);
            const data = await response.json();
            
            if (data.success) {
                state.cepData = data.data;
                fillAddressFromCep(data.data);
                DOM.btnStep1.disabled = false;
                DOM.cepInput.classList.add('valid');
                DOM.cepInput.classList.remove('invalid');
                
                // Já busca frete em background
                prefetchShipping(cep);
            } else {
                showError(DOM.cepError, data.error || 'CEP não encontrado');
                DOM.btnStep1.disabled = true;
                DOM.cepInput.classList.add('invalid');
                DOM.cepInput.classList.remove('valid');
            }
        } catch (error) {
            showError(DOM.cepError, 'Erro ao consultar CEP. Tente novamente.');
            DOM.btnStep1.disabled = true;
        } finally {
            showLoader(DOM.cepLoader, false);
        }
    }

    /**
     * Preenche campos de endereço com dados do CEP
     */
    function fillAddressFromCep(data) {
        if (DOM.streetInput) DOM.streetInput.value = data.street || '';
        if (DOM.neighborhoodInput) DOM.neighborhoodInput.value = data.neighborhood || '';
        if (DOM.cityInput) DOM.cityInput.value = data.city || '';
        
        if (DOM.stateSelect && data.state_id) {
            DOM.stateSelect.value = data.state_id;
        }
        
    }

    /**
     * Pré-carrega opções de frete
     */
    async function prefetchShipping(cep) {
        try {
            const response = await fetch(`${AOPC.urls.shipping}&cep=${cep}&token=${AOPC.token}`);
            const data = await response.json();
            
            if (data.success && data.address_id) {
                state.addressId = data.address_id;
            }
        } catch (error) {
            console.warn('Prefetch shipping failed:', error);
        }
    }

    /**
     * Submit da etapa 2 (dados + endereço)
     */
    async function handleStep2Submit() {
        // Validações
        const name = DOM.nameInput.value.trim();
        const email = DOM.emailInput.value.trim();
        const street = DOM.streetInput.value.trim();
        const number = DOM.numberInput.value.trim();
        const neighborhood = DOM.neighborhoodInput.value.trim();
        const city = DOM.cityInput.value.trim();
        const stateId = DOM.stateSelect.value;
        
        if (!name || !email || !street || !number || !city || !stateId) {
            showError(document.getElementById('aopc-address-error'), 'Preencha todos os campos obrigatórios');
            return;
        }
        
        if (!validateEmail()) {
            return;
        }
        
        setLoading(DOM.btnStep2, true);
        
        try {
            // 1. Salva cliente
            const customerResponse = await fetch(AOPC.urls.saveCustomer, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    firstname: name,
                    email: email,
                    token: AOPC.token
                })
            });
            
            const customerData = await customerResponse.json();
            
            if (!customerData.success) {
                showError(document.getElementById('aopc-address-error'), customerData.error);
                return;
            }
            
            state.customerId = customerData.customer_id;
            
            // 2. Salva endereço
            const addressResponse = await fetch(AOPC.urls.saveAddress, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    cep: DOM.cepInput.value.replace(/\D/g, ''),
                    street: street,
                    number: number,
                    complement: DOM.complementInput.value.trim(),
                    neighborhood: neighborhood,
                    city: city,
                    state_id: stateId,
                    address_id: state.addressId || '',
                    token: AOPC.token
                })
            });
            
            const addressData = await addressResponse.json();
            
            if (!addressData.success) {
                showError(document.getElementById('aopc-address-error'), addressData.error);
                return;
            }
            
            state.addressId = addressData.address_id;
            
            // Atualiza resumo do endereço
            updateAddressSummary(street, number, neighborhood, city);
            
            // Vai para etapa 3
            goToStep(3);
            loadShippingOptions();
            
        } catch (error) {
            showError(document.getElementById('aopc-address-error'), 'Erro ao salvar dados. Tente novamente.');
        } finally {
            setLoading(DOM.btnStep2, false);
        }
    }

    /**
     * Carrega opções de frete
     */
    async function loadShippingOptions() {
        DOM.shippingList.innerHTML = `
            <div class="aopc-loading">
                <div class="aopc-spinner"></div>
                <span>Calculando opções de frete...</span>
            </div>
        `;
        
        try {
            const cep = DOM.cepInput.value.replace(/\D/g, '');
            const response = await fetch(`${AOPC.urls.shipping}&cep=${cep}&token=${AOPC.token}`);
            const data = await response.json();
            
            if (data.success && data.data.length > 0) {
                renderShippingOptions(data.data);
            } else {
                DOM.shippingList.innerHTML = `
                    <div class="aopc-error" style="display:block">
                        Nenhuma opção de frete disponível para este CEP.
                    </div>
                `;
            }
        } catch (error) {
            DOM.shippingList.innerHTML = `
                <div class="aopc-error" style="display:block">
                    Erro ao carregar opções de frete. Tente novamente.
                </div>
            `;
        }
    }

    /**
     * Renderiza opções de frete
     */
    function renderShippingOptions(options) {
        let html = '';
        
        options.forEach((option, index) => {
            const priceClass = option.is_free ? 'aopc-shipping-option__price--free' : '';
            const priceText = option.is_free ? 'Grátis' : option.price_formatted;
            
            html += `
                <div class="aopc-shipping-option ${index === 0 ? 'selected' : ''}" 
                     data-carrier-id="${option.id}"
                     data-delivery-key="${option.key}"
                     data-price="${option.price}">
                    <div class="aopc-shipping-option__radio"></div>
                    ${option.logo ? `<img src="${option.logo}" alt="${option.name}" class="aopc-shipping-option__logo">` : ''}
                    <div class="aopc-shipping-option__info">
                        <div class="aopc-shipping-option__name">${escapeHtml(option.name)}</div>
                        <div class="aopc-shipping-option__delay">${escapeHtml(option.delay)}</div>
                    </div>
                    <div class="aopc-shipping-option__price ${priceClass}">${priceText}</div>
                </div>
            `;
        });
        
        DOM.shippingList.innerHTML = html;
        
        // Bind eventos de seleção
        DOM.shippingList.querySelectorAll('.aopc-shipping-option').forEach(el => {
            el.addEventListener('click', () => selectShipping(el));
        });
        
        // Seleciona primeira opção automaticamente
        if (options.length > 0) {
            selectShipping(DOM.shippingList.querySelector('.aopc-shipping-option'));
        }
    }

    /**
     * Seleciona método de frete
     */
    async function selectShipping(element) {
        // Remove seleção anterior
        DOM.shippingList.querySelectorAll('.aopc-shipping-option').forEach(el => {
            el.classList.remove('selected');
        });
        
        // Adiciona seleção
        element.classList.add('selected');
        
        state.selectedShipping = {
            id: element.dataset.carrierId,
            key: element.dataset.deliveryKey,
            price: parseFloat(element.dataset.price)
        };
        
        DOM.btnStep3.disabled = false;
        
        // Atualiza no servidor
        try {
            const response = await fetch(AOPC.urls.selectShipping, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    carrier_id: state.selectedShipping.id,
                    delivery_key: state.selectedShipping.key,
                    token: AOPC.token
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                updateTotals(data.totals);
            }
        } catch (error) {
            console.error('Error selecting shipping:', error);
        }
    }

    /**
     * Carrega métodos de pagamento
     */
    async function loadPaymentMethods() {
        console.log('=== AOPC: loadPaymentMethods iniciado ===');
        console.log('AOPC: URL base:', AOPC.urls.getPaymentMethods);
        console.log('AOPC: Token:', AOPC.token);
        
        const url = `${AOPC.urls.getPaymentMethods}&token=${AOPC.token}`;
        console.log('AOPC: URL completa:', url);
        
        try {
            console.log('AOPC: Fazendo fetch...');
            const response = await fetch(url);
            console.log('AOPC: Response status:', response.status);
            console.log('AOPC: Response ok:', response.ok);
            
            const text = await response.text();
            console.log('AOPC: Response text:', text);
            
            const data = JSON.parse(text);
            console.log('AOPC: Data parsed:', data);
            
            if (data.success && data.url) {
                console.log('AOPC: Redirecionando para:', data.url);
                window.location.href = data.url;
            } else {
                console.log('AOPC: Sem URL, usando fallback');
                window.location.href = window.location.origin + '/br/aopc-pagamento';
            }
        } catch (error) {
            console.error('AOPC: ERRO:', error);
            console.log('AOPC: Usando fallback por erro');
            window.location.href = window.location.origin + '/br/aopc-pagamento';
        }
    }

    /**
     * Seleciona método de pagamento
     */
    function selectPayment(element) {
        DOM.paymentList.querySelectorAll('.aopc-payment-option').forEach(el => {
            el.classList.remove('selected');
        });
        
        element.classList.add('selected');
        
        state.selectedPayment = {
            module: element.dataset.module,
            action: element.dataset.action
        };
        
        DOM.btnFinish.disabled = false;
    }

    /**
     * Finaliza pedido
     */
    async function handleFinish() {
        if (!state.selectedPayment) {
            showError(document.getElementById('aopc-payment-error'), 'Selecione uma forma de pagamento');
            return;
        }
        
        // Se é pagamento embutido (PagBank), deixa o formulário do PagBank processar
        if (state.selectedPayment.action === 'embedded') {
            // Procura o botão de submit do PagBank e clica nele
            const pagbankForm = DOM.paymentList.querySelector('form');
            const pagbankSubmit = DOM.paymentList.querySelector('button[type="submit"], input[type="submit"], .pagbank-submit, #pagbank-submit');
            
            if (pagbankSubmit) {
                pagbankSubmit.click();
                return;
            }
            
            if (pagbankForm) {
                pagbankForm.submit();
                return;
            }
            
            // Se não encontrou form do PagBank, redireciona para checkout
            setLoading(DOM.btnFinish, true);
            window.location.href = AOPC.urls.checkout || '/finalizar-compra';
            return;
        }
        
        setLoading(DOM.btnFinish, true);
        
        try {
            const response = await fetch(AOPC.urls.placeOrder, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    payment_module: state.selectedPayment.module,
                    token: AOPC.token
                })
            });
            
            const data = await response.json();
            
            if (data.success && data.redirect) {
                window.location.href = data.redirect;
            } else {
                showError(document.getElementById('aopc-payment-error'), data.error || 'Erro ao processar pedido');
                setLoading(DOM.btnFinish, false);
            }
        } catch (error) {
            showError(document.getElementById('aopc-payment-error'), 'Erro ao finalizar. Tente novamente.');
            setLoading(DOM.btnFinish, false);
        }
    }

    /**
     * Navega para uma etapa
     */
    function goToStep(step) {
        // Atualiza estado
        state.currentStep = step;
        
        // Atualiza progress
        DOM.progressSteps.forEach((el, index) => {
            el.classList.remove('aopc-progress__step--active', 'aopc-progress__step--completed');
            
            if (index + 1 < step) {
                el.classList.add('aopc-progress__step--completed');
            } else if (index + 1 === step) {
                el.classList.add('aopc-progress__step--active');
            }
        });
        
        // Atualiza steps
        DOM.steps.forEach(el => {
            el.classList.remove('aopc-step--active');
            if (parseInt(el.dataset.step) === step) {
                el.classList.add('aopc-step--active');
            }
        });
        
        // Scroll para topo do formulário
        DOM.checkout.scrollIntoView({ behavior: 'smooth', block: 'start' });
        
        // Ações específicas por etapa
        if (step === 4) {
            loadPaymentMethods();
        }
    }

    /**
     * Atualiza totais no resumo
     */
    function updateTotals(totals) {
        if (DOM.subtotal) DOM.subtotal.textContent = totals.subtotal;
        if (DOM.shippingTotal) DOM.shippingTotal.textContent = totals.shipping;
        if (DOM.total) DOM.total.textContent = totals.total;
        if (DOM.mobileTotal) DOM.mobileTotal.textContent = totals.total;
        
        if (DOM.shippingRow) {
            DOM.shippingRow.style.display = totals.shipping !== 'R$ 0,00' ? 'flex' : 'none';
        }
    }

    /**
     * Atualiza resumo do endereço
     */
    function updateAddressSummary(street, number, neighborhood, city) {
        if (DOM.summaryAddress && DOM.summaryAddressText) {
            DOM.summaryAddressText.textContent = `${street}, ${number} - ${neighborhood}, ${city}`;
            DOM.summaryAddress.style.display = 'block';
        }
    }

    /**
     * Valida email
     */
    function validateEmail() {
        const email = DOM.emailInput.value.trim();
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        
        if (!regex.test(email)) {
            DOM.emailInput.classList.add('invalid');
            DOM.emailInput.classList.remove('valid');
            return false;
        }
        
        DOM.emailInput.classList.add('valid');
        DOM.emailInput.classList.remove('invalid');
        return true;
    }

    /**
     * Toggle resumo mobile
     */
    function toggleMobileSummary() {
        const summary = document.getElementById('aopc-mobile-summary');
        summary.classList.toggle('expanded');
    }

    // ========================================
    // UTILITÁRIOS
    // ========================================

    function showLoader(element, show) {
        if (element) {
            element.classList.toggle('active', show);
        }
    }

    function showError(element, message) {
        if (element) {
            element.textContent = message;
            element.style.display = 'block';
        }
    }

    function hideError(element) {
        if (element) {
            element.textContent = '';
            element.style.display = 'none';
        }
    }

    function setLoading(button, loading) {
        if (button) {
            button.disabled = loading;
            button.innerHTML = loading 
                ? '<span class="aopc-spinner" style="width:20px;height:20px;border-width:2px"></span> Aguarde...'
                : button.dataset.originalText || button.textContent;
            
            if (!loading && !button.dataset.originalText) {
                button.dataset.originalText = button.textContent;
            }
        }
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Inicializa quando DOM estiver pronto
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

})();
