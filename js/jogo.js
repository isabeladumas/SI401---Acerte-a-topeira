const DURACAO_NIVEL = 30;      // segundos
const MINIMO_INICIAL = 50;         // % minima de acerto no nivel 1
const AUMENTO_MINIMO = 5;          // a % minima sobe isso a cada nivel
const MINIMO_MAXIMO = 100;         // a % minima nunca passa disso
const TEMPO_VISIVEL_INICIAL = 1500;      // ms que o zumbi fica visivel
const REDUCAO_POR_NIVEL = 150;     // quanto ms diminui a cada n�vel
const TEMPO_VISIVEL_MINIMO = 400;  // ms nunca fica abaixo disso
const PAUSA_ENTRE_ZUMBIS = 400;  // ms entre um zumbi e o proximo
const CHANCE_BOMBA = 0.3;          // 30% de bombas

const ZUMBI = "\u{1F9DF}";       
const BOMBA = "\u{1F4A3}";  

const URL_SALVAR_PARTIDA = "php/salvar_partida.php";

const CHAVE_HISTORICO = "zumbee_historico"; // salvo em localStorage (Mudar quando com PHP)
const CHAVE_USUARIO = "zumbee_usuario";

//Elementos da pagina
const botaoIniciar = document.querySelector(".botao");
const botaoDesistir = document.querySelector(".botao-desistir");
const tabuleiro = document.querySelector(".tabela-buracos");
const infoJogo = document.querySelectorAll(".numero--info-jogo");
const numeros = document.querySelectorAll(".numero--info-jogador");
const corpoDiario = document.querySelector(".tabela tbody");

//Estado do jogo
let buracos = [];         // lista de buracos do tabuleiro atual
let jogando = false;
let modoExplosivo = false;
let linhasPartida = 0;
let colunasPartida = 0;

let tempoRestante = DURACAO_NIVEL;
let nivel = 1;

let pontosTotal = 0;      
let pontosNivel = 0;      
let resolvidosNivel = 0;  // zumbis ja resolvidos no nivel (acertados ou que fugiram)

let buracoAtual = null;   // buraco com zumbi agora (null = nenhum)
let tipoAtual = null;     // "zumbi" ou "bomba"

// Timers (guardados para poder limpar)
let timerRelogio = null;
let timerZumbi = null;
let timerPausa = null;

// Deixa o grid.js saber se tem partida rolando (para travar a troca de linhas/colunas/modo)
Object.defineProperty(window, "jogoEmAndamento", { get: function () { return jogando; } });

function atualizarPlacar() {
    numeros[0].innerHTML = tempoRestante;
    numeros[1].innerHTML = nivel;
    numeros[2].innerHTML = pontosTotal;
    numeros[3].innerHTML = calcularPorcentagem() + "%";
    numeros[4].innerHTML = minimoDoNivel() + "%";
}

function minimoDoNivel() {
    const minimo = MINIMO_INICIAL + (nivel - 1) * AUMENTO_MINIMO;
    if (minimo > MINIMO_MAXIMO) {
        return MINIMO_MAXIMO;
    }
    return minimo;
}

function calcularPorcentagem() {
    if (resolvidosNivel == 0 || pontosNivel < 0) {
        return 0;
    }
    return Math.round(pontosNivel / resolvidosNivel * 100);
}

function pararTimers() {
    clearInterval(timerRelogio);
    clearTimeout(timerZumbi);
    clearTimeout(timerPausa);
}

//Zumbi
function mostrarZumbi() {
    // Sorteia entre TODOS os buracos do tabuleiro atual
    const indice = Math.floor(Math.random() * buracos.length);
    buracoAtual = buracos[indice];

    if (modoExplosivo && Math.random() < CHANCE_BOMBA) {
        tipoAtual = "bomba";
        buracoAtual.innerHTML = BOMBA;
    } else {
        tipoAtual = "zumbi";
        buracoAtual.innerHTML = ZUMBI;
    }
    buracoAtual.style.fontSize = "2.5rem";

    // zumbi fica menos tempo a cada nivel
    let tempoVisivel = TEMPO_VISIVEL_INICIAL - (nivel - 1) * REDUCAO_POR_NIVEL;
    if (tempoVisivel < TEMPO_VISIVEL_MINIMO) {
        tempoVisivel = TEMPO_VISIVEL_MINIMO;
    }
    timerZumbi = setTimeout(zumbiFugiu, tempoVisivel);
}

function esconderZumbi() {
    if (buracoAtual != null) {
        buracoAtual.innerHTML = "";
        buracoAtual = null;
        tipoAtual = null;
    }
    if (jogando) {
        timerPausa = setTimeout(mostrarZumbi, PAUSA_ENTRE_ZUMBIS);
    }
}

// Zumbi que sumiu sem ser clicado: conta como resolvido (nao acertado)
function zumbiFugiu() {
    if (tipoAtual == "zumbi") {
        resolvidosNivel++;
        atualizarPlacar();
    }
    esconderZumbi();
}

//Clique nos buracos
tabuleiro.addEventListener("click", function (evento) {
    if (!jogando) {
        return;
    }
    const clicado = evento.target;

    if (clicado == buracoAtual) {
        if (tipoAtual == "zumbi") {
            pontosNivel++;
            pontosTotal++;
            resolvidosNivel++;
        } else {
            // clicou na bomba
            pontosNivel--;
            pontosTotal--;
        }
        atualizarPlacar();
        clearTimeout(timerZumbi);
        esconderZumbi();
    }
});

//Nivel
function terminarNivel() {
    if (calcularPorcentagem() >= minimoDoNivel()) {
        nivel++;
        pontosNivel = 0;
        resolvidosNivel = 0;
        tempoRestante = DURACAO_NIVEL;
        atualizarPlacar();
    } else {
        terminarJogo();
    }
}

//Diario
async function salvarPartida() {
    const partida = {
        linhas: linhasPartida,
        colunas: colunasPartida,
        modo: modoExplosivo ? "Explosivo" : "Clássico",
        pontos: pontosTotal,
        nivel: nivel,
        data: new Date().toISOString()
    };

    try {
        const resposta = await fetch(URL_SALVAR_PARTIDA, {
            method: "POST",
            headers: { "Content-Type": "application/json; charset=UTF-8" },
            body: JSON.stringify(partida)
        });
        const resultado = await resposta.json();
        if (!resposta.ok) {
            throw new Error(resultado.erro || "Falha ao salvar a partida.");
        }
        await mostrarDiario();
    } catch (erro) {
        console.error("Erro ao salvar a partida:", erro);
        alert("Não foi possível salvar a partida: " + erro.message);
    }
}

async function mostrarDiario() {
    try {
        const resposta = await fetch(URL_SALVAR_PARTIDA, {
            method: "GET",
            headers: { "Accept": "application/json" },
            cache: "no-store"
        });
        if (!resposta.ok) {
            throw new Error("Erro HTTP " + resposta.status);
        }
        const historico = await resposta.json();
        if (!Array.isArray(historico)) {
            throw new Error("A resposta do histórico não é uma lista JSON.");
        }

        corpoDiario.replaceChildren();
        //partidas mais recentes primeiro
        historico.slice(0, 10).forEach(function (partida) {
            const linha = document.createElement("tr");
            const dataHora = new Date(partida.data);
            const valores = [
                partida.jogador,
                partida.linhas + " × " + partida.colunas,
                partida.modo,
                partida.pontos,
                partida.nivel,
                Number.isNaN(dataHora.getTime())
                    ? partida.data
                    : dataHora.toLocaleString("pt-BR")
            ];

            valores.forEach(function (valor) {
                const celula = document.createElement("td");
                celula.textContent = valor ?? "";
                linha.appendChild(celula);
            });
            corpoDiario.appendChild(linha);
        });
    } catch (erro) {
        console.error("Erro ao carregar o diário:", erro);
    }
}


function iniciarJogo() {
    if (jogando) {
        return;
    }


    buracos = tabuleiro.querySelectorAll(".buraco");
    const linhas = parseInt(infoJogo[0].textContent);
    const colunas = parseInt(infoJogo[1].textContent);


    if (buracos.length != linhas * colunas) {
        return;
    }

    linhasPartida = linhas;
    colunasPartida = colunas;
    modoExplosivo = infoJogo[2].textContent.toLowerCase().includes("explos");

    jogando = true;
    tempoRestante = DURACAO_NIVEL;
    nivel = 1;
    pontosTotal = 0;
    pontosNivel = 0;
    resolvidosNivel = 0;
    botaoIniciar.disabled = true;
    atualizarPlacar();

    timerRelogio = setInterval(function () {
        tempoRestante--;
        atualizarPlacar();
        if (tempoRestante <= 0) {
            terminarNivel();
        }
    }, 1000);

    mostrarZumbi();
}

function pararJogo() {
    jogando = false;
    pararTimers();
    esconderZumbi();
    botaoIniciar.disabled = false;
}

function terminarJogo() {
    salvarPartida();
    pararJogo();
      if (confirm("Fim de jogo! N�vel: " + nivel + " | Pontos: " + pontosTotal +
       "\n\nDeseja iniciar uma nova partida?")) {
       botaoIniciar.click();
   }
}

function desistirDoJogo() {
    if (!jogando) {
        return;
    }
    if (confirm("Deseja mesmo desistir?")) {
        salvarPartida();
        pararJogo();
    }
}


botaoIniciar.addEventListener("click", function () {
    setTimeout(iniciarJogo, 0);
});
botaoDesistir.addEventListener("click", desistirDoJogo);

mostrarDiario();
numeros[4].innerHTML = minimoDoNivel() + "%";