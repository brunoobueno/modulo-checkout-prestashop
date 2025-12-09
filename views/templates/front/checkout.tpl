{**
 * AOPC - Alquimia One Page Checkout
 * Template principal do checkout
 * 
 * @author Alquimia Indústria
 *}

{extends file='page.tpl'}

{block name='page_header_container'}{/block}
{block name='left_column'}{/block}
{block name='right_column'}{/block}
{block name='breadcrumb'}{/block}

{block name='page_content_container'}
<div id="aopc-checkout" class="aopc-checkout" data-token="{$aopc_token|escape:'htmlall':'UTF-8'}">
    
    {* Header do checkout *}
    <header class="aopc-header">
        <div class="aopc-header__container">
            <a href="{$urls.base_url}" class="aopc-header__logo" title="{$shop.name|escape:'htmlall':'UTF-8'}">
                {if isset($shop.logo)}
                    <img src="{$shop.logo}" alt="{$shop.name|escape:'htmlall':'UTF-8'}" loading="lazy">
                {else}
                    <span>{$shop.name|escape:'htmlall':'UTF-8'}</span>
                {/if}
            </a>
            <div class="aopc-header__secure">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
                <span>Compra Segura</span>
            </div>
        </div>
    </header>

    <main class="aopc-main">
        <div class="aopc-container">
            
            {* Coluna esquerda - Formulário *}
            <div class="aopc-form-column">
                
                {* Indicador de progresso *}
                <div class="aopc-progress">
                    <div class="aopc-progress__step aopc-progress__step--active" data-step="1">
                        <span class="aopc-progress__number">1</span>
                        <span class="aopc-progress__label">CEP</span>
                    </div>
                    <div class="aopc-progress__line"></div>
                    <div class="aopc-progress__step" data-step="2">
                        <span class="aopc-progress__number">2</span>
                        <span class="aopc-progress__label">Dados</span>
                    </div>
                    <div class="aopc-progress__line"></div>
                    <div class="aopc-progress__step" data-step="3">
                        <span class="aopc-progress__number">3</span>
                        <span class="aopc-progress__label">Envio</span>
                    </div>
                    <div class="aopc-progress__line"></div>
                    <div class="aopc-progress__step" data-step="4">
                        <span class="aopc-progress__number">4</span>
                        <span class="aopc-progress__label">Pagamento</span>
                    </div>
                </div>

                {* ETAPA 1: CEP *}
                <section class="aopc-step aopc-step--active" id="aopc-step-1" data-step="1">
                    <h2 class="aopc-step__title">
                        <span class="aopc-step__icon"></span>
                        Onde você quer receber?
                    </h2>
                    
                    <div class="aopc-form-group">
                        <label for="aopc-cep" class="aopc-label">CEP</label>
                        <div class="aopc-input-wrapper">
                            <input 
                                type="text" 
                                id="aopc-cep" 
                                name="cep" 
                                class="aopc-input aopc-input--cep"
                                placeholder="00000-000"
                                maxlength="9"
                                inputmode="numeric"
                                autocomplete="postal-code"
                                {if $aopc_address}value="{$aopc_address.postcode|escape:'htmlall':'UTF-8'}"{/if}
                            >
                            <div class="aopc-input-loader" id="aopc-cep-loader"></div>
                        </div>
                        <a href="https://buscacepinter.correios.com.br/app/endereco/index.php" target="_blank" rel="noopener" class="aopc-link aopc-link--small">
                            Não sei meu CEP
                        </a>
                        <div class="aopc-error" id="aopc-cep-error"></div>
                    </div>

                    <button type="button" class="aopc-btn aopc-btn--primary aopc-btn--full" id="aopc-btn-step1" disabled>
                        Continuar
                    </button>
                </section>

                {* ETAPA 2: Dados pessoais e endereço *}
                <section class="aopc-step" id="aopc-step-2" data-step="2">
                    <h2 class="aopc-step__title">
                        <span class="aopc-step__icon"></span>
                        Seus dados
                    </h2>

                    {* Dados pessoais *}
                    <div class="aopc-form-row">
                        <div class="aopc-form-group aopc-form-group--full">
                            <label for="aopc-name" class="aopc-label">Nome completo *</label>
                            <input 
                                type="text" 
                                id="aopc-name" 
                                name="firstname" 
                                class="aopc-input"
                                placeholder="Seu nome completo"
                                autocomplete="name"
                                {if $aopc_customer}value="{$aopc_customer.firstname|escape:'htmlall':'UTF-8'} {$aopc_customer.lastname|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                    </div>

                    <div class="aopc-form-row">
                        <div class="aopc-form-group aopc-form-group--full">
                            <label for="aopc-email" class="aopc-label">E-mail *</label>
                            <input 
                                type="email" 
                                id="aopc-email" 
                                name="email" 
                                class="aopc-input"
                                placeholder="seu@email.com"
                                autocomplete="email"
                                {if $aopc_customer}value="{$aopc_customer.email|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                    </div>

                    <h3 class="aopc-subtitle">Endereço de entrega</h3>

                    {* Endereço preenchido pelo CEP *}
                    <div class="aopc-form-row">
                        <div class="aopc-form-group aopc-form-group--3">
                            <label for="aopc-street" class="aopc-label">Rua *</label>
                            <input 
                                type="text" 
                                id="aopc-street" 
                                name="street" 
                                class="aopc-input"
                                placeholder="Rua, Avenida..."
                                autocomplete="address-line1"
                                {if $aopc_address}value="{$aopc_address.address1|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                        <div class="aopc-form-group aopc-form-group--1">
                            <label for="aopc-number" class="aopc-label">Número *</label>
                            <input 
                                type="text" 
                                id="aopc-number" 
                                name="number" 
                                class="aopc-input"
                                placeholder="Nº"
                                inputmode="numeric"
                            >
                        </div>
                    </div>

                    <div class="aopc-form-row">
                        <div class="aopc-form-group aopc-form-group--half">
                            <label for="aopc-complement" class="aopc-label">Complemento</label>
                            <input 
                                type="text" 
                                id="aopc-complement" 
                                name="complement" 
                                class="aopc-input"
                                placeholder="Apto, Bloco..."
                                autocomplete="address-line2"
                                {if $aopc_address}value="{$aopc_address.address2|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                        <div class="aopc-form-group aopc-form-group--half">
                            <label for="aopc-neighborhood" class="aopc-label">Bairro *</label>
                            <input 
                                type="text" 
                                id="aopc-neighborhood" 
                                name="neighborhood" 
                                class="aopc-input"
                                placeholder="Bairro"
                                {if $aopc_address}value="{$aopc_address.neighborhood|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                    </div>

                    <div class="aopc-form-row">
                        <div class="aopc-form-group aopc-form-group--half">
                            <label for="aopc-city" class="aopc-label">Cidade *</label>
                            <input 
                                type="text" 
                                id="aopc-city" 
                                name="city" 
                                class="aopc-input"
                                placeholder="Cidade"
                                autocomplete="address-level2"
                                {if $aopc_address}value="{$aopc_address.city|escape:'htmlall':'UTF-8'}"{/if}
                            >
                        </div>
                        <div class="aopc-form-group aopc-form-group--half">
                            <label for="aopc-state" class="aopc-label">Estado *</label>
                            <select id="aopc-state" name="state_id" class="aopc-input aopc-select">
                                <option value="">Selecione</option>
                                {foreach from=$aopc_states item=state}
                                    <option value="{$state.id_state}" data-iso="{$state.iso_code|escape:'htmlall':'UTF-8'}"
                                        {if $aopc_address && $aopc_address.id_state == $state.id_state}selected{/if}>
                                        {$state.name|escape:'htmlall':'UTF-8'}
                                    </option>
                                {/foreach}
                            </select>
                        </div>
                    </div>

                    <input type="hidden" id="aopc-address-id" name="address_id" value="{if $aopc_address}{$aopc_address.id}{/if}">

                    <div class="aopc-error" id="aopc-address-error"></div>

                    <div class="aopc-step__actions">
                        <button type="button" class="aopc-btn aopc-btn--secondary" data-prev-step="1">
                            ← Voltar
                        </button>
                        <button type="button" class="aopc-btn aopc-btn--primary" id="aopc-btn-step2">
                            Continuar
                        </button>
                    </div>
                </section>

                {* ETAPA 3: Frete *}
                <section class="aopc-step" id="aopc-step-3" data-step="3">
                    <h2 class="aopc-step__title">
                        <span class="aopc-step__icon"></span>
                        Escolha o envio
                    </h2>

                    <div class="aopc-shipping-list" id="aopc-shipping-list">
                        <div class="aopc-loading">
                            <div class="aopc-spinner"></div>
                            <span>Calculando opções de frete...</span>
                        </div>
                    </div>

                    <div class="aopc-error" id="aopc-shipping-error"></div>

                    <div class="aopc-step__actions">
                        <button type="button" class="aopc-btn aopc-btn--secondary" data-prev-step="2">
                            ← Voltar
                        </button>
                        <button type="button" class="aopc-btn aopc-btn--primary" id="aopc-btn-step3" disabled>
                            Continuar
                        </button>
                    </div>
                </section>

                {* ETAPA 4: Pagamento *}
                <section class="aopc-step" id="aopc-step-4" data-step="4">
                    <h2 class="aopc-step__title">
                        <span class="aopc-step__icon"></span>
                        Forma de pagamento
                    </h2>

                    <div class="aopc-payment-list" id="aopc-payment-list">
                        <div class="aopc-loading">
                            <div class="aopc-spinner"></div>
                            <span>Carregando formas de pagamento...</span>
                        </div>
                    </div>

                    <div class="aopc-error" id="aopc-payment-error"></div>

                    <div class="aopc-step__actions">
                        <button type="button" class="aopc-btn aopc-btn--secondary" data-prev-step="3">
                            ← Voltar
                        </button>
                        <button type="button" class="aopc-btn aopc-btn--primary aopc-btn--success" id="aopc-btn-finish" disabled>
                            Finalizar Compra
                        </button>
                    </div>
                </section>

            </div>

            {* Coluna direita - Resumo do pedido *}
            <aside class="aopc-summary-column">
                <div class="aopc-summary" id="aopc-summary">
                    <h3 class="aopc-summary__title">
                        Resumo do pedido
                        <span class="aopc-summary__count">({$aopc_products|count} {if $aopc_products|count == 1}item{else}itens{/if})</span>
                    </h3>

                    {* Lista de produtos *}
                    <div class="aopc-summary__products" id="aopc-products-list">
                        {foreach from=$aopc_products item=product}
                            <div class="aopc-product" data-product-id="{$product.id}" data-attribute-id="{$product.id_product_attribute}">
                                <div class="aopc-product__image">
                                    <img src="{$product.image}" alt="{$product.name|escape:'htmlall':'UTF-8'}" loading="lazy">
                                    <span class="aopc-product__qty">{$product.quantity}</span>
                                </div>
                                <div class="aopc-product__info">
                                    <h4 class="aopc-product__name">{$product.name|escape:'htmlall':'UTF-8'|truncate:40:'...'}</h4>
                                    {if $product.attributes}
                                        <span class="aopc-product__attrs">{$product.attributes|escape:'htmlall':'UTF-8'}</span>
                                    {/if}
                                    <span class="aopc-product__price">{$product.total_formatted}</span>
                                </div>
                            </div>
                        {/foreach}
                    </div>

                    {* Totais *}
                    <div class="aopc-summary__totals">
                        <div class="aopc-summary__row">
                            <span>Subtotal</span>
                            <span id="aopc-subtotal">{$aopc_totals.subtotal_formatted}</span>
                        </div>
                        <div class="aopc-summary__row" id="aopc-shipping-row" {if $aopc_totals.shipping == 0}style="display:none"{/if}>
                            <span>Frete</span>
                            <span id="aopc-shipping-total">{$aopc_totals.shipping_formatted}</span>
                        </div>
                        {if $aopc_totals.discount > 0}
                        <div class="aopc-summary__row aopc-summary__row--discount">
                            <span>Desconto</span>
                            <span id="aopc-discount">-{$aopc_totals.discount_formatted}</span>
                        </div>
                        {/if}
                        <div class="aopc-summary__row aopc-summary__row--total">
                            <span>Total</span>
                            <span id="aopc-total">{$aopc_totals.total_formatted}</span>
                        </div>
                    </div>

                    {* Endereço selecionado (aparece após etapa 2) *}
                    <div class="aopc-summary__address" id="aopc-summary-address" style="display:none">
                        <h4>Entregar em:</h4>
                        <p id="aopc-summary-address-text"></p>
                    </div>
                </div>

                {* Selos de segurança *}
                <div class="aopc-trust">
                    <div class="aopc-trust__item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                        <span>Compra 100% Segura</span>
                    </div>
                    <div class="aopc-trust__item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect>
                            <line x1="1" y1="10" x2="23" y2="10"></line>
                        </svg>
                        <span>Pagamento Protegido</span>
                    </div>
                </div>
            </aside>

        </div>
    </main>

    {* Resumo mobile (fixo no rodapé) *}
    <div class="aopc-mobile-summary" id="aopc-mobile-summary">
        <div class="aopc-mobile-summary__toggle" id="aopc-mobile-toggle">
            <span>Ver resumo</span>
            <span id="aopc-mobile-total">{$aopc_totals.total_formatted}</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="18 15 12 9 6 15"></polyline>
            </svg>
        </div>
    </div>

</div>

{* Dados para JavaScript *}
<script>
    window.AOPC = {
        urls: {$aopc_ajax_urls|json_encode nofilter},
        token: '{$aopc_token|escape:'javascript'}',
        cartId: {$aopc_cart_id|intval},
        isLogged: {if $aopc_is_logged}true{else}false{/if},
        currency: {
            sign: '{$aopc_currency->sign|escape:'javascript'}',
            iso: '{$aopc_currency->iso_code|escape:'javascript'}'
        }
    };
</script>
{/block}

{block name='page_footer'}{/block}
