// Identifica o ID da base pela URL
const parametros = new URLSearchParams(window.location.search);
const id_base = parametros.get("id_base");


// Busca os dados da tabela do dicionário
function carregarTabela() {

    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "buscarTabela",
            id_base: id_base
        },

        function(resposta) {

            if (!resposta.sucesso) {
                alert(resposta.mensagem);
                return;
            }

            $("#nome").val(resposta.tabela.nome);
            $("#descricao").val(resposta.tabela.descricao);

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao carregar os dados da tabela."
        );

    });

}


// Busca as colunas vinculadas ao dicionário
function carregarColunas() {

    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "buscarColunas",
            id_base: id_base
        },

        function(resposta) {

            if (!resposta.sucesso) {
                alert(resposta.mensagem);
                return;
            }

            const lista = $("#lista-colunas");

            lista.empty();

            resposta.colunas.forEach(function(coluna) {

                // Cria o grupo de campos da coluna
                const grupo = $("<div>").css({
                    display: "flex",
                    flexDirection: "column",
                    gap: "8px",
                    marginBottom: "20px",
                    maxWidth: "400px"
                });


                // Nome da coluna como título
                const titulo = $("<h3>").text(coluna.nome);


                // Campo Nome
                const labelNome = $("<label>")
                    .text("Nome:")
                    .attr("for", "nome-coluna-" + coluna.id_coluna);

                const inputNome = $("<input>")
                    .attr("type", "text")
                    .attr("id", "nome-coluna-" + coluna.id_coluna)
                    .addClass("campo-coluna")
                    .attr("data-id", coluna.id_coluna)
                    .attr("data-campo", "nome")
                    .val(coluna.nome);


                // Campo Descrição
                const labelDescricao = $("<label>")
                    .text("Descrição:")
                    .attr("for", "descricao-coluna-" + coluna.id_coluna);

                const inputDescricao = $("<textarea>")
                    .attr("id", "descricao-coluna-" + coluna.id_coluna)
                    .attr("rows", "3")
                    .addClass("campo-coluna")
                    .attr("data-id", coluna.id_coluna)
                    .attr("data-campo", "descricao")
                    .val(coluna.descricao);


                // Campo Nome SQL
                const labelNomeSql = $("<label>")
                    .text("Nome SQL:")
                    .attr("for", "nome-sql-coluna-" + coluna.id_coluna);

                const inputNomeSql = $("<input>")
                    .attr("type", "text")
                    .attr("id", "nome-sql-coluna-" + coluna.id_coluna)
                    .addClass("campo-coluna")
                    .attr("data-id", coluna.id_coluna)
                    .attr("data-campo", "nome_sql")
                    .val(coluna.nome_sql);


                // Adiciona os elementos ao grupo
                grupo.append(
                    titulo,
                    labelNome,
                    inputNome,
                    labelDescricao,
                    inputDescricao,
                    labelNomeSql,
                    inputNomeSql
                );


                // Adiciona o grupo à lista
                lista.append(grupo);

            });

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao carregar as colunas."
        );

    });

}


// Busca as funções associadas à base
function carregarFuncoes() {

    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "buscarFuncoes",
            id_base: id_base
        },

        function(resposta) {

            if (!resposta.sucesso) {
                alert(resposta.mensagem);
                return;
            }

            const lista = $("#lista-funcoes");

            lista.empty();


            // Verifica se existem funções associadas à base
            if (resposta.funcoes.length === 0) {

                lista.append(
                    $("<p>").text("Nenhuma função associada a esta base.")
                );

                return;

            }


            // Percorre as funções retornadas pelo PHP
            resposta.funcoes.forEach(function(funcao) {

                // Cria o grupo da função
                const grupo = $("<div>").css({
                    display: "flex",
                    flexDirection: "column",
                    gap: "8px",
                    marginBottom: "20px",
                    maxWidth: "400px"
                });


                // Cabeçalho com nome e botão Remover
                const cabecalho = $("<div>").css({
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "space-between",
                    gap: "15px"
                });


                // Nome da função como título
                const titulo = $("<h3>")
                    .text(funcao.nome)
                    .css({
                        margin: "0"
                    });


                // Botão para remover o vínculo da função com a base
                const botaoRemover = $("<button>")
                    .attr("type", "button")
                    .addClass("btn")
                    .text("Remover")
                    .on("click", function() {

                        removerFuncao(funcao.id_funcao, funcao.nome);

                    });


                // Adiciona o nome e o botão ao cabeçalho
                cabecalho.append(
                    titulo,
                    botaoRemover
                );


                // Descrição da função
                const descricao = $("<p>").text(funcao.descricao);


                // Adiciona os elementos ao grupo
                grupo.append(
                    cabecalho,
                    descricao
                );


                // Adiciona o grupo à lista
                lista.append(grupo);

            });

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao carregar as funções."
        );

    });

}


// Busca as funções que ainda não estão associadas à base
function carregarFuncoesDisponiveis() {

    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "buscarFuncoesDisponiveis",
            id_base: id_base
        },

        function(resposta) {

            if (!resposta.sucesso) {
                alert(resposta.mensagem);
                return;
            }

            const select = $("#funcoes-disponiveis");

            select.empty();

            // Opção inicial
            select.append(
                $("<option>")
                    .val("")
                    .text("Selecione uma função")
            );


            // Verifica se existem funções disponíveis
            if (resposta.funcoes.length === 0) {

                select.append(
                    $("<option>")
                        .val("")
                        .text("Nenhuma outra função disponível")
                        .prop("disabled", true)
                );

                return;

            }


            // Adiciona as funções disponíveis ao dropdown
            resposta.funcoes.forEach(function(funcao) {

                const opcao = $("<option>")
                    .val(funcao.id_funcao)
                    .text(funcao.nome);

                select.append(opcao);

            });

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao carregar as funções disponíveis."
        );

    });

}


// Associa uma função selecionada à base
function adicionarFuncao(id_funcao) {

    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "adicionarFuncaoBase",
            id_base: id_base,
            id_funcao: id_funcao
        },

        function(resposta) {

            if (!resposta.sucesso) {

                alert(resposta.mensagem);

                // Atualiza o dropdown para refletir a situação atual
                carregarFuncoesDisponiveis();

                return;

            }

            // Atualiza a lista de funções associadas
            carregarFuncoes();

            // Atualiza o dropdown, removendo a função recém-associada
            carregarFuncoesDisponiveis();

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao associar a função à base."
        );

        carregarFuncoesDisponiveis();

    });

}


// Remove somente o vínculo entre a função e a base
function removerFuncao(id_funcao, nome_funcao) {

    // Solicita confirmação antes de remover
    const confirmar = confirm(
        "Deseja realmente remover a função '" +
        nome_funcao +
        "' desta base?\n\nA função continuará cadastrada no banco de dados."
    );

    if (!confirmar) {
        return;
    }


    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "removerFuncaoBase",
            id_base: id_base,
            id_funcao: id_funcao
        },

        function(resposta) {

            if (!resposta.sucesso) {

                alert(resposta.mensagem);

                return;

            }

            alert(resposta.mensagem);

            // Atualiza a lista de funções associadas
            carregarFuncoes();

            // A função removida volta a aparecer nas disponíveis
            carregarFuncoesDisponiveis();

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao remover a função da base."
        );

    });

}


// Atualiza a tabela e todas as colunas em uma única transação
function atualizarDicionario() {

    const colunas = [];


    // Agrupa os campos de cada coluna
    $(".campo-coluna").each(function() {

        const id_coluna = $(this).attr("data-id");
        const campo = $(this).attr("data-campo");
        const valor = $(this).val();

        let coluna = colunas.find(function(item) {
            return item.id_coluna === id_coluna;
        });

        if (!coluna) {

            coluna = {
                id_coluna: id_coluna
            };

            colunas.push(coluna);

        }

        coluna[campo] = valor;

    });


    // Envia todos os dados em uma única requisição
    $.post(
        "../../back-end/php/dicionario.php",
        {
            acao: "atualizarDicionario",
            id_base: id_base,

            nome: $("#nome").val(),
            descricao: $("#descricao").val(),

            colunas: JSON.stringify(colunas)
        },

        function(resposta) {

            if (resposta.sucesso) {

                alert(resposta.mensagem);

            } else {

                alert(resposta.mensagem);

            }

        },

        "json"

    ).fail(function(xhr) {

        alert(
            xhr.responseJSON?.mensagem ||
            "Erro ao atualizar o dicionário."
        );

    });

}


// Executa quando a página carregar
$(document).ready(function() {

    // Verifica se o ID da base foi informado
    if (!id_base) {

        alert("ID da base não informado.");

        return;

    }


    // Carrega os dados da tabela, das colunas e das funções
    carregarTabela();
    carregarColunas();
    carregarFuncoes();
    carregarFuncoesDisponiveis();


    // Detecta a seleção de uma função no dropdown
    $("#funcoes-disponiveis").on("change", function() {

        const id_funcao = $(this).val();

        // Ignora a opção inicial
        if (!id_funcao) {
            return;
        }

        // Volta o dropdown para a opção inicial
        $(this).val("");

        // Associa a função selecionada à base
        adicionarFuncao(id_funcao);

    });


    // Intercepta o envio do formulário
    $("#form-dicionario").on("submit", function(event) {

        event.preventDefault();

        atualizarDicionario();

    });

});