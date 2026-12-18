# Contexto para o design das telas

Documento autossuficiente: pode ser colado ou anexado em uma ferramenta de design. O contrato técnico (rotas e dados) está em [arquitetura.md](arquitetura.md).

## O produto
Amigo Secreto é um site para sortear amigo secreto em que o resultado é realmente secreto: nem o organizador, nem quem copiar o banco de dados, descobre quem tirou quem. Foi feito para o Desafio PHP PI, e o principal critério de avaliação é a inovação.

Ninguém cria conta. Cada pessoa usa um link secreto, e o participante tem também um PIN de 6 dígitos.

**Quem usa**
- **Organizador:** cria o grupo, convida, define regras e sorteia. Não vê quem tirou quem, endereços, desejos nem mensagens. Se quiser brincar, entra também como participante.
- **Participante:** entra com o código do grupo, quase sempre pelo celular e vindo de um link no WhatsApp. Preenche desejos e endereço, e volta depois para descobrir quem tirou.

## Diferenciais que o design precisa destacar
1. **Modo cofre:** só link + PIN revelam o par.
2. **Revelação interativa:** raspar ou abrir o presente para ver o nome. É o momento principal do produto e do vídeo de entrega.
3. **Chat anônimo** entre quem dá e quem recebe.
4. **Endereço visível só para quem vai enviar.**
5. **Exclusões** (casal, família), com aviso quando o sorteio fica impossível.
6. **Convite pelo WhatsApp.**

## Telas

### 1. Início
Explica a ideia em poucas palavras. Ações: **Criar grupo** e **Entrar com código**. Explica de forma simples por que é secreto.

### 2. Criar grupo
Campos: nome do grupo, regras (texto longo), valor do presente em R$, data limite para entrar (opcional), data da troca, senha (opcional).

### 3. Entrar no grupo
- Campos: código (6 caracteres; já preenchido se veio do convite), nome, senha (só se o grupo tiver), PIN de 6 dígitos e confirmação.
- Avisar com clareza: **o PIN não pode ser recuperado**.
- Estados: código não encontrado, grupo trancado, prazo encerrado, já sorteado, senha errada, nome já usado.

### 4. Painel do organizador
- Ao criar: destacar que o link do organizador é secreto e precisa ser guardado (copiar).
- Convite: código em destaque, copiar link, enviar pelo WhatsApp.
- Participantes: nome, quantidade de desejos, se cadastrou endereço (sim/não), remover.
- Exclusões: escolher duas pessoas que não podem se tirar; listar e apagar.
- Configurações: editar dados, definir ou remover senha, trancar ou destrancar entradas.
- **Sortear:** desabilitado com menos de 3 pessoas ou se for impossível, mostrando o motivo e os nomes que travam.
- Depois do sorteio: grupo trancado, sem remover pessoas nem editar exclusões. Ação **Desfazer sorteio**, com confirmação: apaga pares, mensagens e status dos presentes.

### 5. Área do participante
- **Primeira visita:** destacar que o link pessoal é secreto e precisa ser guardado (copiar, enviar para si no WhatsApp).
- **Dados do grupo:** regras, valor, data da troca com contagem regressiva, nomes de quem participa.
- **Minha lista de desejos:** cada presente tem título, descrição e até 5 links de compra. Adicionar, editar, apagar.
- **Minha entrega:** endereço para os Correios e detalhes (apartamento sem interfone, casa de difícil acesso). Dizer que só quem tirou a pessoa verá.
- **Antes do sorteio:** estado de espera.
- **Depois do sorteio, cofre fechado:** pedir o PIN. Estados: PIN errado e muitas tentativas (esperar 15 min).
- **Revelação:** interação de raspar ou abrir, com alternativa por botão. Deve dar para pular nas próximas visitas.
- **Cofre aberto, "Quem eu tirei":** nome, desejos com links, endereço e detalhes, chat anônimo, status do presente (comprado; enviado, com código de rastreio opcional), botão para fechar o cofre. Fecha sozinho em 30 min.
- **"Quem me tirou":** chat com a pessoa sem identidade, status do presente a caminho, confirmar recebimento. Não exige PIN.
- As duas conversas precisam ser **visualmente inconfundíveis**, para ninguém escrever na errada e se entregar.

### 6. Link inválido ou expirado
Mensagem simples, com caminho para o início. Os grupos são apagados 30 dias após a data da troca.

## Estados a desenhar
Lista vazia (participantes, desejos, mensagens), carregando, erro de campo, botão desabilitado com motivo, confirmação de ação destrutiva, textos longos (nome grande, regras extensas) e grupo com 3 e com 50 pessoas.

## Diretrizes
- **Celular primeiro** (a partir de 360 px); o painel do organizador também deve funcionar bem no desktop.
- Tema claro por padrão.
- Cores sólidas, sem gradientes. Evitar o azul/roxo genérico de SaaS.
- Ícones de uma galeria real (Lucide, Tabler, Phosphor); sem emoji como ícone.
- Avisos e confirmações em **dialog ou toast**, nunca em faixa fixa na página.
- Campos de PIN e senha sem preenchimento automático do navegador; o PIN abre o teclado numérico.
- Contraste AA, foco visível, alvos de toque de pelo menos 44 px e respeito a `prefers-reduced-motion`.
- Textos em português do Brasil, curtos, informais e sem termo técnico.

## Implementação
Vue 3 com TypeScript, Inertia e Tailwind CSS 4. Ajuda receber: cores, tipografia, espaçamentos e raios como variáveis; componentes com seus estados; e cada tela nas versões celular e desktop. HTML com CSS ou Tailwind é o formato mais fácil de aproveitar.

## Dados de exemplo
Grupo "Natal da Firma", código `K7M2QX`, até R$ 80, troca em 23/12/2026. Participantes: Ana, Bruno, Carla, Diego, Elisa. Exclusão: Ana e Bruno. Desejo: "Caneca térmica 500 ml", "De preferência preta", com um link de loja. Detalhe de entrega: "Apto 302, interfone quebrado, ligar ao chegar".
