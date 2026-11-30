// Perfil do jogador via AJAX (XMLHttpRequest), como na Unidade 19.
// Duas requisicoes independentes, cada uma com seu proprio objeto XHR:
//   1) carregarDados(): GET  carregar_perfil.php -> preenche o formulario
//   2) enviarDados():   POST salvar_perfil.php   -> salva nome, telefone e e-mail

let xhttpCarregar;
let xhttpSalvar;

// ---------- Mensagens na tela ----------
function mostrarMensagem(tipo, textos) {
    const caixa = document.getElementById("mensagem");
    caixa.textContent = "";

    if (tipo === "sucesso") {
        caixa.className = "mensagem-sucesso";
        caixa.textContent = textos[0];
    } else {
        caixa.className = "mensagem-erro";
        const lista = document.createElement("ul");
        textos.forEach(function (texto) {
            const item = document.createElement("li");
            item.textContent = texto;   // textContent: nao interpreta HTML
            lista.appendChild(item);
        });
        caixa.appendChild(lista);
    }
    caixa.hidden = false;
}

// Sessao expirada (HTTP 401): volta para o login
function tratarNaoAutenticado() {
    window.location.href = "login.html";
}

// ---------- 1) Carregar os dados do jogador ----------
function carregarDados() {
    xhttpCarregar = new XMLHttpRequest();

    if (!xhttpCarregar) {
        alert("Não foi possível criar um objeto XMLHttpRequest.");
        return false;
    }
    xhttpCarregar.onreadystatechange = mostraDados;
    xhttpCarregar.open("GET", "php/carregar_perfil.php", true);
    xhttpCarregar.send();
}

function mostraDados() {
    try {
        if (xhttpCarregar.readyState === XMLHttpRequest.DONE) {
            if (xhttpCarregar.status === 200) {
                const resposta = JSON.parse(xhttpCarregar.responseText);
                const u = resposta.usuario;

                document.getElementById("nome").value = u.nome;
                document.getElementById("telefone").value = u.telefone;
                document.getElementById("email").value = u.email;
                document.getElementById("nascimento").value = u.data_nascimento;
                document.getElementById("cpf").value = u.cpf;
                document.getElementById("usuario").value = u.username;
            } else if (xhttpCarregar.status === 401) {
                tratarNaoAutenticado();
            } else {
                mostrarMensagem("erro", ["Não foi possível carregar seus dados."]);
            }
        }
    } catch (e) {
        mostrarMensagem("erro", ["Ocorreu uma exceção: " + e.message]);
    }
}

// ---------- 2) Enviar as alteracoes ----------
function enviarDados() {
    // Somente os tres campos editaveis sao enviados
    const nome = document.getElementById("nome").value;
    const telefone = document.getElementById("telefone").value;
    const email = document.getElementById("email").value;

    xhttpSalvar = new XMLHttpRequest();

    if (!xhttpSalvar) {
        alert("Não foi possível criar um objeto XMLHttpRequest.");
        return false;
    }
    xhttpSalvar.onreadystatechange = mostraResposta;
    xhttpSalvar.open("POST", "php/salvar_perfil.php", true);
    xhttpSalvar.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhttpSalvar.send(
        "nome=" + encodeURIComponent(nome) +
        "&telefone=" + encodeURIComponent(telefone) +
        "&email=" + encodeURIComponent(email)
    );
}

function mostraResposta() {
    try {
        if (xhttpSalvar.readyState === XMLHttpRequest.DONE) {
            if (xhttpSalvar.status === 200) {
                const resposta = JSON.parse(xhttpSalvar.responseText);

                if (resposta.sucesso) {
                    mostrarMensagem("sucesso", [resposta.mensagem]);
                    // Atualiza os campos com o que o servidor realmente gravou
                    document.getElementById("nome").value = resposta.usuario.nome;
                    document.getElementById("telefone").value = resposta.usuario.telefone;
                    document.getElementById("email").value = resposta.usuario.email;
                } else {
                    mostrarMensagem("erro", resposta.erros);
                }
            } else if (xhttpSalvar.status === 401) {
                tratarNaoAutenticado();
            } else {
                mostrarMensagem("erro", ["Um problema ocorreu ao salvar. Tente novamente."]);
            }
        }
    } catch (e) {
        mostrarMensagem("erro", ["Ocorreu uma exceção: " + e.message]);
    }
}

// ---------- Ligacao com a pagina ----------
window.addEventListener("load", function () {
    carregarDados();

    // Intercepta o submit (a pagina nao recarrega); a validacao HTML5 continua valendo
    document.getElementById("formPerfil").addEventListener("submit", function (evento) {
        evento.preventDefault();
        enviarDados();
    });
});
