
<?php
require_once "conexao.php";
$logado = !empty($_SESSION["cliente_id"]) || !empty($_SESSION["profissional_id"]);
$destinoConta = !empty($_SESSION["cliente_id"]) ? "painel_cliente.php" : (!empty($_SESSION["profissional_id"]) ? "painel_profissional.php" : "login.php");
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="Encontre profissionais de confiança para cuidar da sua casa com o CasaResolve.">
<title>CasaResolve | Cuidado profissional para sua casa</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css?v=20261117-signature">
</head>
<body class="cr-home">

<header class="cr-header">
<div class="cr-nav wrap">
<a class="cr-brand" href="index.php">
<img src="img/logo_projeto.png" alt="CasaResolve">
</a>

<nav aria-label="Navegação principal">
<a class="current" href="index.php">Início</a>
<a href="profissionais.php">Profissionais</a>
<a href="#como-funciona">Como funciona</a>
<a href="#sobre">Sobre</a>
</nav>

<div class="cr-actions">
<a class="cr-login" href="<?= htmlspecialchars($destinoConta) ?>">
<?= $logado ? 'Minha conta' : 'Entrar' ?>
</a>
<a class="cr-btn cr-btn-small" href="solicitar.php">
Solicitar serviço <span>↗</span>
</a>
<button type="button" class="cr-menu" aria-label="Abrir menu"
aria-expanded="false"
onclick="const menu = document.querySelector('.cr-header nav'); menu.classList.toggle('open'); this.setAttribute('aria-expanded', menu.classList.contains('open'))">
☰
</button>
</div>
</div>
</header>

<main>

<section class="cr-hero">
<div class="cr-hero-glow"></div>
<div class="wrap cr-hero-grid">
<div class="cr-hero-copy">
<span class="cr-kicker"><i></i> CUIDADO COM A SUA CASA, SEM COMPLICAÇÃO</span>
<h1>Sua casa em boas mãos. <em>Seu tempo de volta.</em></h1>
<p>Encontre profissionais para reparos, instalações, limpeza e manutenção. Você explica o que precisa; a gente aproxima você de quem resolve.</p>
<div class="cr-hero-actions">
<a class="cr-btn" href="profissionais.php">Encontrar profissional <span>→</span></a>
<a class="cr-text-link" href="cadastro_profissional.php">Sou profissional <span>↗</span></a>
</div>
<div class="cr-trust">
<div class="cr-avatars"><b>CR</b><b>+</b><b>✓</b></div>
<div>
<strong>Praticidade do primeiro contato à conclusão</strong>
<small>Solicite, combine os detalhes e acompanhe seu atendimento.</small>
</div>
</div>
</div>

<div class="cr-hero-art">
<div class="cr-art-orbit"></div>
<div class="cr-art-photo">
<img src="img/manutencao.png" alt="Profissional realizando manutenção residencial">
</div>
<div class="cr-float-card cr-float-top">
<span class="cr-float-icon">⌂</span>
<div><strong>Seu lar, bem cuidado</strong><small>Serviços para o dia a dia</small></div>
</div>
<div class="cr-float-card cr-float-bottom">
<span class="cr-check">✓</span>
<div><strong>Do pedido ao atendimento</strong><small>Mais organização em cada etapa</small></div>
</div>
<span class="cr-art-stamp">CASA<br>RESOLVE</span>
</div>
</div>
<div class="wrap cr-hero-bottom">
<span>RESOLVA COM MAIS TRANQUILIDADE</span>
<span class="cr-line"></span>
<span>PROFISSIONAIS PARA SUA ROTINA</span>
</div>
</section>

<section class="cr-benefits wrap">
<article><span class="cr-benefit-icon">⌕</span><div><strong>Encontre com facilidade</strong><p>Explore categorias e profissionais em um só lugar.</p></div></article>
<article><span class="cr-benefit-icon">◷</span><div><strong>Combine do seu jeito</strong><p>Descreva o serviço, informe endereço e horário.</p></div></article>
<article><span class="cr-benefit-icon">♡</span><div><strong>Mais clareza no processo</strong><p>Alinhe o atendimento e os valores antes de pagar.</p></div></article>
</section>

<section class="cr-section wrap">
<div class="cr-section-head">
<div>
<span class="cr-kicker">ENCONTRE A SOLUÇÃO</span>
<h2>O que sua casa <em>precisa hoje?</em></h2>
<p>Escolha uma categoria para começar. O próximo passo é encontrar o profissional ideal.</p>
</div>
<a class="cr-underlink" href="profissionais.php">Ver todos os profissionais <span>→</span></a>
</div>

<div class="cr-categories">
<a class="cr-category" href="profissionais.php?servico=Encanador">
<div class="cr-category-img"><img src="img/encanador.png" alt="Serviços de encanamento"><span>01</span></div>
<div class="cr-category-info"><div><h3>Encanamento</h3><p>Vazamentos, torneiras e tubulações.</p></div><b>↗</b></div>
</a>

<a class="cr-category" href="profissionais.php?servico=Eletricista">
<div class="cr-category-img"><img src="img/eletricista.png" alt="Serviços elétricos"><span>02</span></div>
<div class="cr-category-info"><div><h3>Elétrica</h3><p>Instalações, tomadas e iluminação.</p></div><b>↗</b></div>
</a>

<a class="cr-category" href="profissionais.php?servico=Diarista">
<div class="cr-category-img"><img src="img/diarista.png" alt="Serviços de limpeza"><span>03</span></div>
<div class="cr-category-info"><div><h3>Limpeza</h3><p>Organização e cuidado com os ambientes.</p></div><b>↗</b></div>
</a>

<a class="cr-category" href="profissionais.php?servico=Manutenção">
<div class="cr-category-img"><img src="img/manutencao.png" alt="Manutenção residencial"><span>04</span></div>
<div class="cr-category-info"><div><h3>Manutenção</h3><p>Reparos e melhorias para sua casa.</p></div><b>↗</b></div>
</a>
</div>
</section>

<section class="cr-process" id="como-funciona">
<div class="wrap">
<div class="cr-section-head">
<div>
<span class="cr-kicker">SIMPLES EM CADA ETAPA</span>
<h2>Resolver ficou <em>mais fácil.</em></h2>
<p>Um caminho claro para você pedir o serviço e acompanhar o atendimento.</p>
</div>
</div>
<div class="cr-steps">
<article><span>01</span><h3>Conte o que precisa</h3><p>Escolha a categoria e descreva o problema com os detalhes importantes.</p></article>
<article><span>02</span><h3>Combine o atendimento</h3><p>Informe endereço, data e horário para alinhar a visita com o profissional.</p></article>
<article><span>03</span><h3>Avalie e aprove o valor</h3><p>O profissional avalia o serviço e apresenta as condições antes de qualquer pagamento.</p></article>
<article><span>04</span><h3>Acompanhe a conclusão</h3><p>Consulte o andamento do pedido pela sua área de cliente.</p></article>
</div>
</div>
</section>

<section class="cr-pro-banner" id="sobre">
<div class="wrap cr-pro-inner">
<div>
<span class="cr-kicker cr-kicker-light">VOCÊ É PROFISSIONAL?</span>
<h2>Seu trabalho merece <em>ser encontrado.</em></h2>
<p>Faça parte do CasaResolve e apresente seus serviços a pessoas que precisam de ajuda em casa.</p>
<a class="cr-btn cr-btn-light" href="cadastro_profissional.php">Quero me cadastrar <span>→</span></a>
</div>
<div class="cr-banner-mark">CR<span>+</span></div>
</div>
</section>

</main>

<footer class="cr-footer">
<div class="wrap cr-footer-grid">
<div class="cr-footer-brand">
<a href="index.php"><img src="img/logo_projeto.png" alt="CasaResolve"></a>
<p>Conectando pessoas e profissionais para cuidar do que mais importa: seu lar.</p>
</div>
<div>
<strong>Explore</strong>
<a href="index.php">Início</a>
<a href="profissionais.php">Profissionais</a>
<a href="solicitar.php">Solicitar serviço</a>
</div>
<div>
<strong>Minha conta</strong>
<a href="login.php">Entrar como cliente</a>
<a href="login_profissional.php">Entrar como profissional</a>
<a href="admin_login.php">Área administrativa</a>
</div>
<div class="cr-footer-contact">
<strong>CasaResolve</strong>
<span>Serviços residenciais com mais praticidade.</span>
<span class="cr-footer-dot">● Atendimento organizado, do pedido à conclusão</span>
</div>
</div>
<div class="wrap cr-copyright">
<span>© <?= date('Y') ?> CasaResolve. Todos os direitos reservados.</span>
<span>Feito para facilitar o cuidado com sua casa.</span>
</div>
</footer>

<script>
/* Navegação interna sem recarregar a página: Início <-> Profissionais */
(() => {
    const mainAtual = () => document.querySelector('body > main');
    let navegando = false;

    function atualizarMenu(url) {
        const ehProfissionais = /\/profissionais\.php$/.test(url.pathname);
        document.querySelectorAll('.cr-header nav a').forEach(link => {
            const href = link.getAttribute('href') || '';
            link.classList.toggle('current', ehProfissionais
                ? href.startsWith('profissionais.php')
                : href === 'index.php');
        });
    }

    async function carregarPagina(url, adicionarHistorico = true) {
        if (navegando) return;
        navegando = true;

        const principal = mainAtual();
        if (principal) principal.setAttribute('aria-busy', 'true');

        try {
            const resposta = await fetch(url.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });

            if (!resposta.ok) throw new Error('Não foi possível carregar esta seção.');

            const html = await resposta.text();
            const documento = new DOMParser().parseFromString(html, 'text/html');
            const novoMain = documento.querySelector('main');
            const main = mainAtual();

            if (!novoMain || !main) throw new Error('A seção solicitada não foi encontrada.');

            main.replaceWith(novoMain);
            document.title = documento.title || 'CasaResolve';
            atualizarMenu(url);

            if (adicionarHistorico) {
                history.pushState(
                    { casaResolve: true },
                    '',
                    url.pathname + url.search + url.hash
                );
            }

            if (url.hash) {
                requestAnimationFrame(() => {
                    const alvo = document.getElementById(decodeURIComponent(url.hash.slice(1)));
                    if (alvo) alvo.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            } else {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }

        } catch (erro) {
            console.error('CasaResolve navegação:', erro);
            window.location.href = url.href;
        } finally {
            navegando = false;
            const main = mainAtual();
            if (main) main.removeAttribute('aria-busy');
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a[href]');

        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;

        // Mantém Sobre e Como funciona acessíveis também na tela de profissionais.
        const main = mainAtual();

        if (url.hash && link.getAttribute('href').startsWith('#') &&
            main && main.classList.contains('professionals-page')) {
            url.pathname = new URL('index.php', window.location.href).pathname;
        }

        const ehRotaInterna = /\/(?:index|profissionais)\.php$/.test(url.pathname);
        const ehAncora = Boolean(url.hash) &&
            (url.pathname === window.location.pathname || /\/index\.php$/.test(url.pathname));

        if (!ehRotaInterna && !ehAncora) return;

        if (url.hash && url.pathname === window.location.pathname) {
            const alvoAtual = document.getElementById(decodeURIComponent(url.hash.slice(1)));

            if (alvoAtual) {
                event.preventDefault();
                history.pushState(
                    { casaResolve: true },
                    '',
                    url.pathname + url.search + url.hash
                );
                alvoAtual.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return;
            }
        }

        event.preventDefault();
        carregarPagina(url, true);
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        const main = mainAtual();

        const estaNaRota = /\/profissionais\.php$/.test(url.pathname)
            ? main && main.classList.contains('professionals-page')
            : main && !main.classList.contains('professionals-page');

        if (!estaNaRota || url.hash) {
            carregarPagina(url, false);
        } else {
            atualizarMenu(url);
        }
    });

    atualizarMenu(new URL(window.location.href));
})();
</script>

</body>
</html>
