{**
 * AOPC - Template de Pagamento Transparente
 * Renderiza opcoes de pagamento com abas
 *}

{extends file='page.tpl'}

{block name='page_content'}
<section id="aopc-payment-content" class="aopc-payment-wrapper">
    <div class="container">
        <div class="row">
            <div class="col-md-8">
                <div class="aopc-payment-page">
                    <div class="aopc-payment-header">
                        <h1>Finalizar Pagamento</h1>
                        <p class="aopc-total-display">Total: <strong>{$aopc_total|default:'R$ 0,00'}</strong></p>
                    </div>
                    
                    {* Hook para JS/CSS do PagBank *}
                    {if isset($payment_top_html) && $payment_top_html}
                        {$payment_top_html nofilter}
                    {/if}
                    
                    {if isset($payment_options_list) && $payment_options_list|count > 0}
                        {* Abas de selecao *}
                        <div class="aopc-payment-tabs">
                            {foreach from=$payment_options_list item=option key=index}
                                <button type="button" 
                                        class="aopc-tab-btn {if $index == 0}active{/if}" 
                                        data-tab="payment-tab-{$index}">
                                    {if $option.logo}
                                        <img src="{$option.logo}" alt="" class="aopc-tab-logo">
                                    {/if}
                                    <span>{$option.call_to_action|escape:'html'}</span>
                                </button>
                            {/foreach}
                        </div>
                        
                        {* Conteudo das abas *}
                        <div class="aopc-payment-contents">
                            {foreach from=$payment_options_list item=option key=index}
                                <div class="aopc-tab-content {if $index == 0}active{/if}" id="payment-tab-{$index}">
                                    {if $option.form}
                                        <div class="aopc-payment-form" data-payment-index="{$index}">
                                            {$option.form nofilter}
                                            <div class="aopc-submit-wrapper">
                                                <button type="button" class="btn btn-success btn-lg aopc-finalize-btn" data-form-index="{$index}">
                                                    <i class="material-icons">check</i> Finalizar e Pagar
                                                </button>
                                            </div>
                                        </div>
                                    {elseif $option.additional_info}
                                        <div class="aopc-payment-info">
                                            {$option.additional_info nofilter}
                                        </div>
                                        {if $option.action}
                                            <form method="POST" action="{$option.action}">
                                                <button type="submit" class="btn btn-primary btn-lg aopc-submit-btn">
                                                    Finalizar Pagamento
                                                </button>
                                            </form>
                                        {/if}
                                    {elseif $option.action}
                                        <div class="aopc-payment-action">
                                            <a href="{$option.action}" class="btn btn-primary btn-lg aopc-submit-btn">
                                                Finalizar Pagamento
                                            </a>
                                        </div>
                                    {/if}
                                </div>
                            {/foreach}
                        </div>
                    {else}
                        <div class="alert alert-warning">
                            Nenhuma forma de pagamento disponivel.
                        </div>
                    {/if}
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="aopc-payment-summary">
                    <h3>Resumo do pedido</h3>
                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span>{$aopc_subtotal|default:'R$ 0,00'}</span>
                    </div>
                    <div class="summary-line">
                        <span>Frete</span>
                        <span>{$aopc_shipping|default:'R$ 0,00'}</span>
                    </div>
                    <div class="summary-line summary-total">
                        <span>Total</span>
                        <strong>{$aopc_total|default:'R$ 0,00'}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.aopc-payment-wrapper {
    padding: 30px 0;
    min-height: 60vh;
}
.aopc-payment-page {
    background: #fff;
    border-radius: 8px;
    padding: 25px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}
.aopc-payment-header {
    margin-bottom: 25px;
    text-align: center;
}
.aopc-payment-header h1 {
    margin: 0 0 10px 0;
    font-size: 24px;
    font-weight: 600;
    color: #333;
}
.aopc-total-display {
    font-size: 16px;
    color: #666;
}
.aopc-total-display strong {
    color: #2563eb;
    font-size: 20px;
}

/* Abas */
.aopc-payment-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 25px;
    padding-bottom: 20px;
    border-bottom: 2px solid #eee;
}
.aopc-tab-btn {
    flex: 1;
    min-width: 120px;
    padding: 15px 20px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    background: #f9f9f9;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    font-size: 14px;
    font-weight: 500;
    color: #333;
}
.aopc-tab-btn:hover {
    border-color: #2563eb;
    background: #f0f7ff;
}
.aopc-tab-btn.active {
    border-color: #2563eb;
    background: #e8f0fe;
    color: #2563eb;
    font-weight: 600;
}
.aopc-tab-logo {
    max-height: 30px;
    max-width: 80px;
}

/* Conteudo */
.aopc-tab-content {
    display: none;
    animation: fadeIn 0.3s ease;
}
.aopc-tab-content.active {
    display: block;
}
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}
.aopc-payment-form {
    padding: 20px;
    background: #fafafa;
    border-radius: 8px;
}
/* Estiliza botoes do PagBank */
.aopc-payment-form .btn-info,
.aopc-payment-form .btn-primary,
.aopc-payment-form button[type="submit"] {
    background: #2563eb !important;
    border-color: #2563eb !important;
    color: #fff !important;
    padding: 12px 25px;
    font-size: 15px;
    font-weight: 600;
    border-radius: 6px;
    margin-top: 15px;
}
.aopc-payment-form .btn-info:hover,
.aopc-payment-form .btn-primary:hover,
.aopc-payment-form button[type="submit"]:hover {
    background: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
}

/* Botao Finalizar */
.aopc-submit-wrapper {
    margin-top: 30px;
    padding-top: 25px;
    border-top: 2px solid #e0e0e0;
    text-align: center;
}
.aopc-finalize-btn {
    background: #16a34a !important;
    border-color: #16a34a !important;
    color: #fff !important;
    padding: 18px 50px !important;
    font-size: 18px !important;
    font-weight: 700 !important;
    border-radius: 8px !important;
    text-transform: uppercase;
    letter-spacing: 1px;
    box-shadow: 0 4px 15px rgba(22, 163, 74, 0.3);
    transition: all 0.3s ease;
}
.aopc-finalize-btn:hover {
    background: #15803d !important;
    border-color: #15803d !important;
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(22, 163, 74, 0.4);
}
.aopc-finalize-btn i {
    vertical-align: middle;
    margin-right: 8px;
}

/* Resumo */
.aopc-payment-summary {
    background: #fff;
    border-radius: 8px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    position: sticky;
    top: 20px;
}
.aopc-payment-summary h3 {
    font-size: 18px;
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}
.summary-line {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    font-size: 14px;
    color: #666;
}
.summary-total {
    border-top: 2px solid #333;
    margin-top: 10px;
    padding-top: 15px;
    font-size: 18px;
    color: #333;
}
.summary-total strong {
    color: #2563eb;
}

/* Responsivo */
@media (max-width: 768px) {
    .aopc-payment-tabs {
        flex-direction: column;
    }
    .aopc-tab-btn {
        flex-direction: row;
        justify-content: center;
    }
}
</style>

<script>
var aopcCustomerName = '{if isset($aopc_customer.firstname)}{$aopc_customer.firstname|escape:"javascript"} {$aopc_customer.lastname|escape:"javascript"}{/if}';
var aopcCustomerEmail = '{if isset($aopc_customer.email)}{$aopc_customer.email|escape:"javascript"}{/if}';
var aopcAddressAddress1 = '{if isset($aopc_address.address1)}{$aopc_address.address1|escape:"javascript"}{/if}';
var aopcAddressPostcode = '{if isset($aopc_address.postcode)}{$aopc_address.postcode|escape:"javascript"}{/if}';
var aopcAddressCity = '{if isset($aopc_address.city)}{$aopc_address.city|escape:"javascript"}{/if}';
var aopcAddressState = '{if isset($aopc_address.state_iso)}{$aopc_address.state_iso|escape:"javascript"}{/if}';
var aopcAddressPhone = '{if isset($aopc_address.phone)}{$aopc_address.phone|escape:"javascript"}{/if}';
var aopcAddressNeighborhood = '{if isset($aopc_address.other)}{$aopc_address.other|escape:"javascript"}{/if}';
</script>
{literal}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Extrai numero do endereco (formato: "Rua X, 123")
    var addressParts = aopcAddressAddress1.split(',');
    var street = addressParts[0] ? addressParts[0].trim() : aopcAddressAddress1;
    var number = addressParts[1] ? addressParts[1].trim() : '';
    
    // Pre-preenche campos do PagBank
    function fillPagBankFields() {
        // Nome
        var nameFields = ['pix_name', 'card_name', 'bankslip_name', 'wallet_name'];
        nameFields.forEach(function(id) {
            var el = document.getElementById(id);
            if (el && !el.value && aopcCustomerName) el.value = aopcCustomerName;
        });
        
        // Telefone
        var phoneFields = ['pix_phone', 'card_phone', 'bankslip_phone', 'wallet_phone'];
        phoneFields.forEach(function(id) {
            var el = document.getElementById(id);
            if (el && !el.value && aopcAddressPhone) el.value = aopcAddressPhone;
        });
        
        // Endereco de cobranca - todos os tipos de pagamento
        var prefixes = ['pix', 'bankslip', 'card', 'wallet'];
        prefixes.forEach(function(prefix) {
            var postcode = document.getElementById(prefix + '_postcode_invoice');
            var addr = document.getElementById(prefix + '_address_invoice');
            var num = document.getElementById(prefix + '_number_invoice');
            var district = document.getElementById(prefix + '_address2_invoice');
            var city = document.getElementById(prefix + '_city_invoice');
            var state = document.getElementById(prefix + '_state_invoice');
            
            if (postcode && !postcode.value && aopcAddressPostcode) postcode.value = aopcAddressPostcode;
            if (addr && !addr.value && street) addr.value = street;
            if (num && !num.value && number) num.value = number;
            if (district && !district.value && aopcAddressNeighborhood) district.value = aopcAddressNeighborhood;
            if (city && !city.value && aopcAddressCity) city.value = aopcAddressCity;
            if (state && aopcAddressState) state.value = aopcAddressState;
        });
    }
    
    // Preenche campos apos um pequeno delay
    setTimeout(fillPagBankFields, 500);
    
    // Sistema de abas
    var tabBtns = document.querySelectorAll('.aopc-tab-btn');
    var tabContents = document.querySelectorAll('.aopc-tab-content');
    
    tabBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var targetId = this.getAttribute('data-tab');
            tabBtns.forEach(function(b) { b.classList.remove('active'); });
            tabContents.forEach(function(c) { c.classList.remove('active'); });
            this.classList.add('active');
            var target = document.getElementById(targetId);
            if (target) target.classList.add('active');
        });
    });
    
    // Botoes de finalizar pagamento
    var finalizeBtns = document.querySelectorAll('.aopc-finalize-btn');
    finalizeBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var formIndex = this.getAttribute('data-form-index');
            var formWrapper = document.querySelector('.aopc-payment-form[data-payment-index="' + formIndex + '"]');
            
            if (formWrapper) {
                var form = formWrapper.querySelector('form');
                if (form) {
                    var onsubmitAttr = form.getAttribute('onsubmit');
                    var checkoutFunctions = {
                        'ps_pixCheckout': ps_pixCheckout,
                        'ps_cardCheckout': ps_cardCheckout,
                        'ps_bankslipCheckout': ps_bankslipCheckout,
                        'ps_walletCheckout': ps_walletCheckout
                    };
                    
                    var submitted = false;
                    for (var funcName in checkoutFunctions) {
                        if (onsubmitAttr && onsubmitAttr.indexOf(funcName) !== -1) {
                            if (typeof checkoutFunctions[funcName] === 'function') {
                                var evt = new Event('submit');
                                evt.bubbles = true;
                                evt.cancelable = true;
                                checkoutFunctions[funcName](evt);
                                submitted = true;
                                break;
                            }
                        }
                    }
                    if (!submitted) form.submit();
                } else {
                    alert('Formulario nao encontrado. Recarregue a pagina.');
                }
            }
        });
    });
});
</script>
{/literal}
{/block}

{block name='left_column'}{/block}
{block name='right_column'}{/block}
