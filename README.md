# AOPC - Alquimia One Page Checkout

Módulo de checkout simplificado para PrestaShop 1.7.8.9

## 📋 Descrição

O AOPC substitui o checkout padrão do PrestaShop por uma experiência moderna, rápida e otimizada para conversão. Desenvolvido especialmente para o mercado brasileiro, com CEP como passo inicial.

## ✨ Características

- **One Page Checkout** - Todas as etapas em uma única página
- **Mobile-first** - Design responsivo otimizado para dispositivos móveis
- **CEP como início** - Consulta automática via ViaCEP
- **Frete instantâneo** - Integração com Frenet
- **Pagamento integrado** - Compatível com PagBank/PagSeguro
- **Guest checkout** - Compra sem criar conta
- **Performance** - CSS crítico, JS com defer, cache de CEP
- **Compatível** - Funciona com tema Grano1 e outros

## 📦 Instalação

### Método 1: Via Back Office

1. Compacte a pasta `aopc` em um arquivo ZIP
2. Acesse **Módulos > Gerenciador de Módulos**
3. Clique em **Enviar um módulo**
4. Selecione o arquivo ZIP
5. Após upload, clique em **Configurar**

### Método 2: Via FTP

1. Faça upload da pasta `aopc` para `/modules/`
2. Acesse **Módulos > Gerenciador de Módulos**
3. Busque por "AOPC"
4. Clique em **Instalar**

### Após instalação

1. Vá em **Configurar** no módulo
2. Ative o módulo
3. Configure as opções desejadas
4. **Limpe o cache** do PrestaShop

## ⚙️ Configuração

| Opção | Descrição |
|-------|-----------|
| Ativar AOPC | Liga/desliga o checkout personalizado |
| Checkout como Convidado | Permite compra sem criar conta |
| API de CEP | Seleciona provedor de consulta de CEP |

## 🔧 Requisitos

- PrestaShop 1.7.0 a 1.7.99
- PHP 7.2 ou superior
- Módulo de frete instalado (Frenet recomendado)
- Módulo de pagamento instalado (PagBank recomendado)

## 📁 Estrutura de Arquivos

```
aopc/
├── aopc.php                    # Arquivo principal do módulo
├── config.xml                  # Configuração XML
├── index.php                   # Segurança
├── README.md                   # Esta documentação
├── controllers/
│   └── front/
│       ├── checkout.php        # Controller do checkout
│       └── ajax.php            # Controller AJAX
└── views/
    ├── css/
    │   ├── aopc-critical.css   # CSS crítico (above the fold)
    │   └── aopc.css            # CSS completo
    ├── js/
    │   └── aopc.js             # JavaScript principal
    └── templates/
        └── front/
            └── checkout.tpl    # Template Smarty
```

## 🚀 Fluxo do Checkout

```
1. CEP → 2. Dados + Endereço → 3. Frete → 4. Pagamento → ✓ Confirmação
```

### Etapa 1 - CEP
- Campo único de CEP
- Consulta automática via ViaCEP
- Preenchimento automático do endereço

### Etapa 2 - Dados Pessoais e Endereço
- Nome completo
- E-mail
- Endereço (preenchido pelo CEP)
- Número (obrigatório)
- Complemento (opcional)

### Etapa 3 - Método de Envio
- Lista de transportadoras do Frenet
- Preço e prazo de entrega
- Seleção por radio button

### Etapa 4 - Pagamento
- Métodos disponíveis do PagBank
- Cartão, Pix, Boleto
- Redirecionamento para pagamento

## 🎨 Personalização

### Cores

Edite as variáveis CSS em `views/css/aopc-critical.css`:

```css
:root {
    --aopc-primary: #2563eb;      /* Cor principal */
    --aopc-primary-hover: #1d4ed8;
    --aopc-success: #16a34a;      /* Cor de sucesso */
    --aopc-error: #dc2626;        /* Cor de erro */
    --aopc-text: #1f2937;         /* Cor do texto */
    --aopc-border: #e5e7eb;       /* Cor das bordas */
    --aopc-bg: #f9fafb;           /* Cor de fundo */
}
```

### Template

O template usa Smarty e herda de `page.tpl`. Para customizações avançadas, copie o template para seu tema:

```
themes/seu-tema/modules/aopc/views/templates/front/checkout.tpl
```

## 🔌 Integração com Módulos

### Frenet

O AOPC detecta automaticamente o módulo Frenet instalado e usa suas transportadoras.

### PagBank / PagSeguro

Compatível com os módulos:
- `pagseguro`
- `pagbank`
- `pagseguropro`

O módulo redireciona para a página de pagamento do módulo instalado.

## 🐛 Solução de Problemas

### Checkout não aparece

1. Verifique se o módulo está ativo
2. Limpe o cache do PrestaShop
3. Verifique se há produtos no carrinho

### Frete não carrega

1. Verifique se o módulo Frenet está instalado e ativo
2. Confirme que o CEP é válido
3. Verifique logs em `var/logs/`

### Erro ao salvar cliente

1. Verifique permissões de escrita no banco
2. Confirme que o e-mail é válido
3. Verifique se o cliente já existe

### CSS não carrega

1. Limpe o cache do navegador
2. Limpe o cache do PrestaShop
3. Verifique se os arquivos existem em `/modules/aopc/views/css/`

## 📊 Performance

O módulo foi otimizado para carregamento rápido:

- **CSS crítico inline** - Renderização imediata
- **JavaScript com defer** - Não bloqueia renderização
- **Cache de CEP** - 24h de cache para consultas
- **Lazy loading** - Imagens carregam sob demanda
- **Minificação** - CSS/JS compactos

## 📝 Changelog

### v1.0.0
- Versão inicial
- Checkout em 4 etapas
- Integração ViaCEP
- Compatibilidade Frenet e PagBank
- Design responsivo mobile-first

## 📄 Licença

MIT License - Uso livre para projetos comerciais e pessoais.

## 👨‍💻 Suporte

Desenvolvido para Alquimia Indústria.

---

**AOPC** - Checkout que converte! 🚀
