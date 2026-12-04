# Verificação do número de IVA

Verifique os números de IVA através do VIES e recalcule o IVA para compras comerciais transfronteiriças elegíveis.

JOObox VAT Manager é um módulo para PrestaShop 8.x e 9.x. Valida números de IVA através do VIES e recalcula o total das encomendas B2B transfronteiriças elegíveis. Em modo multiloja, cada loja tem os seus próprios perfis de vendedor e definições. O módulo requer PHP 8.1 ou posterior em 64 bits, numa versão compatível com o PrestaShop instalado.

## Instale o módulo PrestaShop

Baixe o ZIP de instalação e sua soma de verificação SHA-256 nos ativos de lançamento do GitHub. Verifique a soma de verificação e carregue o ZIP de instalação através do Module Manager. Os arquivos de origem automáticos do GitHub são para desenvolvedores.

## Configurar a validação VIES e o IVA nas encomendas de empresas da UE

1. **Definições · Armazéns de expedição**. No multishop, primeiro selecione a loja. Abra Definições, adicione um perfil de vendedor e insira o nome comercial registrado. Em Armazéns de expedição, adicione um armazém. Insira o país ou região e o código postal desse armazém.
2. **Guardar e verificar o número de IVA**. Use o número de identificação de IVA do vendedor emitido para o território do armazém. Caso o armazém utilize um registo separado, insira seu número na seção do armazém. Use Guardar e verificar o número de IVA. Quando o perfil estiver pronto, ele poderá ser selecionado nas definições do formulário de encomenda. Renove a verificação VIES a cada 30 dias.
3. **Encomendas para empresas da UE**. Habilite o recurso para a loja, selecione o perfil do vendedor e a transportadora ativa, escolha pelo menos uma forma de pagamento compatível e salve. Este processo de encomenda usa produtos físicos comuns, um pacote e o formulário de encomenda PrestaShop padrão de várias etapas.

## Execute um pedido de teste e revise-o no Back Office

Numa loja de teste, insira a empresa compradora e o seu número de IVA confirmado pelo VIES no endereço de faturação. Escolha a entrega no território de IVA do comprador fora do território de IVA do armazém e confirme a transportadora configurada. Na etapa de pagamento compare o total recalculado com o encomenda e a fatura.

**Revisão do IVA.** A lista Encomendas mostra uma coluna de revisão do IVA para encomendas onde o módulo aplicou a isenção. Abra o encomenda para verificar os dados da empresa, tanto números de IVA quanto entrega. Marque a revisão como concluída quando tiver verificado as informações. O pagamento e o cumprimento mantêm seus próprios status.

## Rotas de IVA suportadas

O módulo cobre remessas comerciais elegíveis de um território com IVA da UE apoiado para outro. Abrange também os movimentos de mercadorias elegíveis entre a UE e a Irlanda do Norte utilizando números de IVA XI. Um vendedor baseado no Reino Unido, Canadá ou Noruega pode usar este fluxo de trabalho ao enviar produtos de um armazém qualificado com registro de IVA verificado para esse território. Encomendas nacionais e envios diretos da Grã-Bretanha (Inglaterra, Escócia e País de Gales), Canadá ou Noruega seguem as taxas configuradas no PrestaShop. O IVA de importação e os procedimentos alfandegários exigem uma configuração separada.

## Documentação e downloads

- [Documentação técnica em inglês](README.md)
- [Cobertura e limites fiscais (inglês)](TAX_COVERAGE.md)
- [Lançamentos do GitHub](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/releases)
- [Informar um problema](https://github.com/JOO-INTERNET-MEDIA-LTD/jooim_vat_manager/issues/new/choose)
- [Joobox Module License 1.0](LICENSE)

A licença requer um link joobox.eu visível e clicável no rodapé da loja.
