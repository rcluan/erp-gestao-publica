// Capturas de tela do manual (dados do órgão demo, após `bin/artisan dev:fresh`).
// Uso: node capturar.js [pasta-destino] [filtro]   (REFAZER=1 sobrescreve; CHROME=/caminho/do/chrome)
const puppeteer = require('puppeteer-core');
const fs = require('fs');
const path = require('path');
const os = require('os');
const { execSync } = require('child_process');

const REPO = path.resolve(__dirname, '../../..');
const destino = path.resolve(process.argv[2] || path.join(REPO, 'docs/manual/img'));
const filtro = process.argv[3] || '';
const DEMO = 'http://demo.localhost:8000';
const CENTRAL = 'http://localhost:8000';

// [arquivo, url, opções] agrupados por login
const grupos = [
  { email: null, base: DEMO, shots: [
    ['nucleo-login', '/app/login'],
    ['nucleo-verificar', '/verificar'],
  ]},
  { email: 'admin@plataforma.local', painel: 'admin', base: CENTRAL, shots: [
    ['plataforma-orgaos', '/admin/tenants'],
    ['plataforma-orgao', '/admin/tenants/demo/edit', { full: true }],
  ]},
  { email: 'admin@demo.local', base: DEMO, shots: [
    ['nucleo-painel', '/app', { full: true }],
    ['nucleo-usuarios', '/app/users'],
    ['nucleo-usuario', '/app/users/2/edit', { full: true }],
    ['nucleo-perfis', '/app/perfis'],
    ['nucleo-perfil', '/app/perfis/5/edit', { full: true, max: 2200 }],
    ['nucleo-unidades', '/app/unidades'],
    ['nucleo-pessoas', '/app/pessoas'],
    ['nucleo-pessoa', '/app/pessoas/1/edit', { full: true }],
    ['nucleo-familias', '/app/familias'],
    ['nucleo-familia', '/app/familias/1/edit', { full: true }],
    ['nucleo-auditoria', '/app/auditoria'],
  ]},
  { email: 'tecnica@demo.local', base: DEMO, shots: [
    ['social-painel', '/app', { full: true }],
    ['social-prontuarios', '/app/social/prontuarios'],
    ['social-prontuario-novo', '/app/social/prontuarios/create', { full: true }],
    ['social-prontuario', '/app/social/prontuarios/1', { full: true, max: 2600 }],
    ['social-prontuario-abas', '/app/social/prontuarios/1', { clicar: 'SCFV' }],
    ['social-atendimentos', '/app/social/atendimentos'],
    ['social-atendimento-novo', '/app/social/atendimentos/create', { full: true }],
    ['social-acompanhamentos', '/app/social/acompanhamentos'],
    ['social-acompanhamento', '/app/social/acompanhamentos/1/edit', { full: true, max: 2400 }],
    ['social-encaminhamentos', '/app/social/encaminhamentos'],
    ['social-encaminhamento-retorno', '/app/social/encaminhamentos', { clicar: 'Registrar retorno' }],
    ['social-visitas', '/app/social/visitas'],
    ['social-visita-nova', '/app/social/visitas/create', { full: true }],
    ['social-visita-registrar', '/app/social/visitas', { clicar: 'Registrar visita' }],
    ['social-atividades', '/app/social/atividades-coletivas'],
    ['social-scfv-grupos', '/app/social/scfv'],
    ['social-scfv-grupo', '/app/social/scfv/1', { full: true, max: 2400 }],
    ['social-scfv-inscrever', '/app/social/scfv/1', { clicar: ['Participantes', 'Inscrever participante'] }],
    ['pdf-social-scfv-frequencia', '/social/documentos/scfv-frequencia/1', { pdf: true }],
    ['social-beneficios', '/app/social/beneficios'],
    ['social-beneficio-solicitar', '/app/social/beneficios', { clicar: 'Registrar solicitação' }],
    ['social-beneficio-parecer', '/app/social/beneficios', { clicar: 'Parecer técnico' }],
    ['social-beneficio-entregar', '/app/social/beneficios', { clicar: 'Registrar entrega' }],
    ['pdf-social-beneficio-recibo', '/social/documentos/beneficio-recibo/1', { pdf: true }],
    ['pdf-social-prontuario', '/social/documentos/prontuario/1', { pdf: true }],
    ['pdf-social-encaminhamento', '/social/documentos/encaminhamento/2', { pdf: true }],
  ]},
  { email: 'creas@demo.local', base: DEMO, shots: [
    ['social-violacoes', '/app/social/violacoes'],
    ['social-medidas', '/app/social/medidas-socioeducativas'],
  ]},
  { email: 'recepcao@demo.local', base: DEMO, shots: [
    ['social-recepcao-atendimento', '/app/social/atendimentos/create', { full: true }],
  ]},
  { email: 'social@demo.local', base: DEMO, shots: [
    ['social-territorios', '/app/social/territorios'],
    ['social-beneficio-tipos', '/app/social/tipos-beneficio'],
    ['social-beneficio-deferir', '/app/social/beneficios', { clicar: 'Deferir' }],
    ['social-gestao-painel', '/app'],
  ]},
  { email: 'orientador@demo.local', base: DEMO, shots: [
    ['social-scfv-encontro', '/app/social/scfv/1', { clicar: ['Encontros e frequência', 'Registrar encontro'] }],
  ]},
  { email: 'educacao@demo.local', base: DEMO, shots: [
    ['edu-painel', '/app', { full: true }],
    ['edu-escolas', '/app/escolas'],
    ['edu-escola', '/app/escolas/1/edit', { full: true, max: 2600 }],
    ['edu-anos-letivos', '/app/anos-letivos'],
    ['edu-ano-letivo', '/app/anos-letivos/1/edit', { full: true }],
    ['edu-series', '/app/series'],
    ['edu-componentes', '/app/componentes'],
    ['edu-turmas', '/app/turmas'],
    ['edu-turma', '/app/turmas/1/edit', { full: true, max: 2600 }],
    ['edu-alunos', '/app/alunos'],
    ['edu-aluno', '/app/alunos/1', { full: true }],
    ['edu-matriculas', '/app/matriculas'],
    ['edu-matricula-nova', '/app/matriculas/create', { full: true }],
    ['edu-matricula', '/app/matriculas/1', { full: true }],
    ['edu-profissionais', '/app/profissionais-escolares'],
    ['edu-relatorios', '/app/educacao/relatorios', { full: true }],
    ['edu-censo', '/app/educacao/censo-escolar', { full: true, max: 2400 }],
    ['pdf-edu-declaracao', '/educacao/documentos/declaracao-matricula/1', { pdf: true }],
    ['pdf-edu-boletim', '/educacao/documentos/boletim/1', { pdf: true }],
  ]},
  { email: 'professora@demo.local', base: DEMO, shots: [
    ['edu-diario', '/app/educacao/diario', { full: true, definir: { turma_id: 1, componente_id: 1 } }],
    ['edu-notas', '/app/educacao/notas', { full: true, definir: { turma_id: 2, componente_id: 5, periodo_id: 1 } }],
  ]},
  { email: 'secretaria@demo.local', base: DEMO, shots: [
    ['edu-refeicoes', '/app/refeicoes'],
  ]},
  { email: 'nutricionista@demo.local', base: DEMO, shots: [
    ['edu-cardapios', '/app/cardapios'],
    ['edu-cardapio', '/app/cardapios/1/edit', { full: true, max: 2400 }],
    ['edu-estoque', '/app/estoque'],
    ['edu-generos', '/app/generos'],
    ['edu-fornecedores', '/app/fornecedores'],
  ]},
  { email: 'transporte@demo.local', base: DEMO, shots: [
    ['edu-rotas-escolares', '/app/rotas-escolares'],
    ['edu-rota-escolar', '/app/rotas-escolares/1/edit', { full: true, max: 2400 }],
  ]},
  { email: 'frota@demo.local', base: DEMO, shots: [
    ['frota-veiculos', '/app/frota/veiculos'],
    ['frota-condutores', '/app/frota/condutores'],
    ['frota-rotas', '/app/frota/rotas'],
    ['frota-rota', '/app/frota/rotas/3/edit', { full: true }],
    ['frota-viagens', '/app/frota/viagens'],
    ['frota-viagem-nova', '/app/frota/viagens/create', { full: true }],
  ]},
];

const espera = (ms) => new Promise((r) => setTimeout(r, ms));

async function login(page, base, painel, email) {
  execSync('bin/artisan cache:clear', { cwd: REPO, stdio: 'ignore' }); // limite de tentativas de login
  await page.goto(`${base}/${painel}/login`, { waitUntil: 'load' });
  await espera(1000);
  await page.type('input[type=email]', email);
  await page.type('input[type=password]', 'password');
  await Promise.all([page.waitForNavigation({ waitUntil: 'load', timeout: 60000 }), page.click('button[type=submit]')]);
}

async function capturar(page, base, [nome, url, op = {}]) {
  const arquivo = path.join(destino, `${nome}.png`);
  if (op.pdf) {
    await page.goto(`${base}/up`, { waitUntil: 'domcontentloaded' }); // mesma origem para o fetch levar a sessão
    const b64 = await page.evaluate(async (u) => {
      const r = await fetch(u, { credentials: 'include' });
      const buf = new Uint8Array(await r.arrayBuffer());
      let s = ''; for (const b of buf) s += String.fromCharCode(b);
      return btoa(s);
    }, base + url);
    const tmp = path.join(os.tmpdir(), `${nome}.pdf`);
    fs.writeFileSync(tmp, Buffer.from(b64, 'base64'));
    execSync(`pdftoppm -png -r 80 -f 1 -l 1 -singlefile ${tmp} ${arquivo.replace(/\.png$/, '')}`);
    return;
  }
  await page.goto(base + url, { waitUntil: 'domcontentloaded', timeout: 60000 });
  await espera(3500); // widgets carregados sob demanda
  if (op.rolarAte) {
    await page.evaluate((sel) => document.querySelector(sel)?.scrollIntoView(), op.rolarAte);
    await espera(2500); // abas de relacionamento carregam ao entrar na tela
  }
  if (op.selecionar) {
    // preenche, em rodadas, todo <select> vazio com a primeira opção (Livewire recarrega os dependentes)
    for (let i = 0; i < op.selecionar; i++) {
      await page.evaluate(() => {
        for (const sel of document.querySelectorAll('main select')) {
          if (sel.value) continue;
          const opcao = [...sel.options].find((o) => o.value);
          if (!opcao) continue;
          sel.value = opcao.value;
          sel.dispatchEvent(new Event('input', { bubbles: true }));
          sel.dispatchEvent(new Event('change', { bubbles: true }));
          break;
        }
      });
      await espera(2000);
    }
  }
  if (op.definir) {
    // define campos do formulário Livewire (statePath "data"), um por vez, para disparar os carregamentos
    for (const [campo, valor] of Object.entries(op.definir)) {
      await page.evaluate(async (c, v) => {
        const el = document.querySelector('main [wire\\:id]');
        await window.Livewire.find(el.getAttribute('wire:id')).set(`data.${c}`, v);
      }, campo, valor);
      await espera(2000);
    }
  }
  // clica em botões/abas pelo texto, em sequência (ex.: abrir uma aba e depois a ação dela)
  for (const texto of [].concat(op.clicar || [])) {
    await page.evaluate((t) => {
      const el = [...document.querySelectorAll('button, a')].find((b) => b.textContent.trim() === t);
      el?.scrollIntoView({ block: 'center' });
      el?.click();
    }, texto);
    await espera(2200);
  }
  if (op.full) {
    // rola até o fim para disparar o carregamento das abas/widgets sob demanda
    await page.evaluate(() => window.scrollTo(0, document.documentElement.scrollHeight));
    await espera(2000);
    await page.evaluate(() => window.scrollTo(0, 0));
    const altura = await page.evaluate(() => document.documentElement.scrollHeight);
    await page.setViewport({ width: 1366, height: Math.min(altura, op.max || 2000) });
    await espera(800);
    await page.screenshot({ path: arquivo });
    await page.setViewport({ width: 1366, height: 800 });
  } else {
    await page.screenshot({ path: arquivo });
  }
}

(async () => {
  fs.mkdirSync(destino, { recursive: true });
  const browser = await puppeteer.launch({ executablePath: process.env.CHROME || '/usr/bin/google-chrome', headless: true, args: ['--no-sandbox', '--lang=pt-BR'] });
  for (const g of grupos) {
    const shots = g.shots.filter(([n]) => n.includes(filtro) && (process.env.REFAZER || !fs.existsSync(path.join(destino, `${n}.png`))));
    if (!shots.length) continue;
    const ctx = await browser.createBrowserContext();
    const page = await ctx.newPage();
    await page.setViewport({ width: 1366, height: 800 });
    try {
      if (g.email) await login(page, g.base, g.painel || 'app', g.email);
      await page.close();
      for (const s of shots) {
        // aba nova por captura: requisições pendentes da página anterior não seguram conexões
        const aba = await ctx.newPage();
        await aba.setViewport({ width: 1366, height: 800 });
        try { await capturar(aba, g.base, s); console.log('ok', s[0]); } catch (e) { console.log('ERRO', s[0], e.message); }
        await aba.close();
      }
    } catch (e) { console.log('ERRO login', g.email, e.message); }
    await ctx.close();
  }
  await browser.close();
})();
