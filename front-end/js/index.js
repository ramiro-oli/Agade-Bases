// função que lista as bases
function carregarBases() {
    // envia requisição para o php
    $.post(
        "../../back-end/php/script.php",
        {
            acao: "listarBases"
        },

        // executa quando o php responder
        function(resposta) {
            // salva o local onde as bases devem ser adicionadas
            const lista_bases = $("#lista-bases");

            // limpa a lista antes de adicionar as bases
            lista_bases.empty();

            // para cada base executa isso
            resposta.bases.forEach(function(base) {

                // verifica se a base possui dicionário
                if (base.possui_dicionario) {

                    // base com dicionário
                    const linha = $(`
                        <tr>
                            <td>
                                <a href="formulario.html?id_base=${base.id_base}">
                                    ${base.nome}
                                </a>
                            </td>

                            <td>
                                <a href="dicionario.html?id_base=${base.id_base}">
                                    Editar dicionário
                                </a>
                            </td>
                        </tr>
                    `);

                    lista_bases.append(linha);

                } else {

                    // base sem dicionário: ocupa as duas colunas
                    const linha = $(`
                        <tr>
                            <td colspan="2">
                                <a href="formulario.html?id_base=${base.id_base}">
                                    ${base.nome}
                                </a>
                            </td>
                        </tr>
                    `);

                    lista_bases.append(linha);
                }
            });

        },
        "json"
    );
}

// executa a função ao carregar a página
$(document).ready(function() {
    carregarBases();
});