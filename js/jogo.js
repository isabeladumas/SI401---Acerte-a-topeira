const DURACAO_NIVEL = 30;      // segundos
const MINIMO_PASSAR = 80;        //% zumbis pra passar
const TEMPO_VISIVEL_INICIAL = 1500;      // ms que o zumbi fica visivel
const REDUCAO_POR_NIVEL = 150;     // quanto ms diminui a cada nível
const TEMPO_VISIVEL_MINIMO = 400;  // ms nunca fica abaixo disso
const PAUSA_ENTRE_ZUMBIS = 400;  // ms entre um zumbi e o proximo
const CHANCE_BOMBA = 0.3;          // 30% de bombas

const ZUMBI = "\u{1F9DF}";       // emoji do zumbi (escrito como codigo para nao quebrar no salvamento)
const BOMBA = "\u{1F4A3}";       // emoji do bomba (escrito como codigo para nao quebrar no salvamento)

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

let pontosTotal = 0;      // placar da partida (acertos - bombas)
let pontosNivel = 0;      // placar do do nivel atual
let mostradosNivel = 0;   // zumbis exibidos no nivel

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
    numeros[4].innerHTML = MINIMO_PASSAR + "%";
}

function calcularPorcentagem() {
    if (mostradosNivel == 0 || pontosNivel < 0) {
        return 0;
    }
    return Math.round(pontosNivel / mostradosNivel * 100);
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
        mostradosNivel++;
        atualizarPlacar();
    }
    buracoAtual.style.fontSize = "2.5rem";

    // zumbi fica menos tempo a cada nivel
    let tempoVisivel = TEMPO_VISIVEL_INICIAL - (nivel - 1) * REDUCAO_POR_NIVEL;
    if (tempoVisivel < TEMPO_VISIVEL_MINIMO) {
        tempoVisivel = TEMPO_VISIVEL_MINIMO;
    }
    timerZumbi = setTimeout(esconderZumbi, tempoVisivel);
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
    if (calcularPorcentagem() >= MINIMO_PASSAR) {
        nivel++;
        pontosNivel = 0;
        mostradosNivel = 0;
        tempoRestante = DURACAO_NIVEL;
        atualizarPlacar();
    } else {
        terminarJogo();
    }
}

//Diario
function salvarPartida() {
    const historico = JSON.parse(localStorage.getItem(CHAVE_HISTORICO)) || [];
    historico.push({
        jogador: localStorage.getItem(CHAVE_USUARIO) || "Jogador",
        linhas: linhasPartida,
        colunas: colunasPartida,
        modo: modoExplosivo ? "Explosivo" : "Classico",
        pontos: pontosTotal,
        nivel: nivel,
        data: new Date().toLocaleString("pt-BR")
    });
    localStorage.setItem(CHAVE_HISTORICO, JSON.stringify(historico));
    mostrarDiario();
}

function mostrarDiario() {
    const historico = JSON.parse(localStorage.getItem(CHAVE_HISTORICO)) || [];
    corpoDiario.innerHTML = "";

    // mostra as ultimas 10 partidas, a mais recente primeiro
    for (let i = historico.length - 1; i >= 0 && i >= historico.length - 10; i--) {
        const partida = historico[i];
        corpoDiario.innerHTML += "<tr><td>" + partida.data + "</td><td>" +
            partida.modo + "</td><td>" + partida.pontos + "</td></tr>";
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
    mostradosNivel = 0;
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
    alert("Fim de jogo! Nível: " + nivel + " | Pontos: " + pontosTotal);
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