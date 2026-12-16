<?php

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

// Schemas utilizados
$schema_bases_fontes = 'agade_software';
$schema_dicionario = 'ramon';
$schema_dados = 'public';


/**
 * Cria o dicionário e registra suas colunas.
 */
function criarDicionario(
    $conn,
    $id_base,
    $schema_bases_fontes,
    $schema_dicionario,
    $schema_dados
) {

    $transacao_iniciada = false;

    try {

        // 1. Validar o ID recebido
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Buscar a tabela de destino da base
        $sql = "
            SELECT tabela_destino
            FROM {$schema_bases_fontes}.bases
            WHERE id_base = $1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao consultar a base: ' . pg_last_error($conn)
            );
        }

        $base = pg_fetch_assoc($resultado);

        if (!$base) {
            throw new Exception('A base não foi encontrada.');
        }

        $tabela_destino = trim($base['tabela_destino'] ?? '');

        if ($tabela_destino === '') {
            throw new Exception(
                'A base não possui uma tabela de destino configurada.'
            );
        }


        // 3. Verificar se já existe um dicionário
        $sql = "
            SELECT id_tabela
            FROM {$schema_dicionario}.tabelas
            WHERE id_base = $1
            LIMIT 1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao verificar o dicionário: ' .
                pg_last_error($conn)
            );
        }

        if (pg_fetch_assoc($resultado)) {
            throw new Exception(
                'Já existe um dicionário para essa base.'
            );
        }


        // 4. Buscar as colunas da tabela de destino
        $sql = "
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = $1
              AND table_name = $2
            ORDER BY ordinal_position
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$schema_dados, $tabela_destino]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao consultar as colunas: ' .
                pg_last_error($conn)
            );
        }

        $colunas = [];

        while ($coluna = pg_fetch_assoc($resultado)) {

            $nome_coluna = $coluna['column_name'];

            $colunas[] = [
                'nome' => $nome_coluna,
                'descricao' => '...',
                'nome_sql' => $nome_coluna
            ];

        }

        if (count($colunas) === 0) {
            throw new Exception(
                'Nenhuma coluna foi encontrada na tabela de destino.'
            );
        }


        // 5. Iniciar transação
        if (!pg_query($conn, 'BEGIN')) {
            throw new Exception(
                'Não foi possível iniciar a transação.'
            );
        }

        $transacao_iniciada = true;


        // 6. Inserir a tabela no dicionário
        $sql = "
            INSERT INTO {$schema_dicionario}.tabelas
                (nome, descricao, id_base)
            VALUES
                ($1, $2, $3)
            RETURNING id_tabela
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [
                $tabela_destino,
                '...',
                $id_base
            ]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao criar a tabela do dicionário: ' .
                pg_last_error($conn)
            );
        }

        $tabela = pg_fetch_assoc($resultado);

        if (!$tabela) {
            throw new Exception(
                'Não foi possível obter o ID da tabela criada.'
            );
        }

        $id_tabela = $tabela['id_tabela'];


        // 7. Inserir as colunas
        $sql = "
            INSERT INTO {$schema_dicionario}.colunas
                (nome, descricao, nome_sql, id_tabela)
            VALUES
                ($1, $2, $3, $4)
        ";

        foreach ($colunas as $coluna) {

            $resultado = pg_query_params(
                $conn,
                $sql,
                [
                    $coluna['nome'],
                    $coluna['descricao'],
                    $coluna['nome_sql'],
                    $id_tabela
                ]
            );

            if (!$resultado) {
                throw new Exception(
                    'Erro ao inserir a coluna "' .
                    $coluna['nome'] . '": ' .
                    pg_last_error($conn)
                );
            }

        }


        // 8. Confirmar transação
        if (!pg_query($conn, 'COMMIT')) {
            throw new Exception(
                'Erro ao confirmar a transação.'
            );
        }

        $transacao_iniciada = false;


        // 9. Retornar sucesso
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Dicionário criado com sucesso.',
            'id_tabela' => $id_tabela,
            'tabela_destino' => $tabela_destino,
            'quantidade_colunas' => count($colunas)
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        if ($transacao_iniciada) {
            pg_query($conn, 'ROLLBACK');
        }

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Busca os dados da tabela do dicionário.
 */
function buscarTabela(
    $conn,
    $id_base,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Buscar os dados da tabela
        $sql = "
            SELECT nome, descricao
            FROM {$schema_dicionario}.tabelas
            WHERE id_base = $1
            LIMIT 1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao buscar a tabela: ' .
                pg_last_error($conn)
            );
        }

        $tabela = pg_fetch_assoc($resultado);

        if (!$tabela) {
            throw new Exception(
                'O dicionário dessa base não foi encontrado.'
            );
        }


        // 3. Retornar os dados
        echo json_encode([
            'sucesso' => true,
            'tabela' => $tabela
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Busca todas as colunas vinculadas ao dicionário.
 */
function buscarColunas(
    $conn,
    $id_base,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Buscar as colunas
        $sql = "
            SELECT
                c.id_coluna,
                c.nome,
                c.descricao,
                c.nome_sql
            FROM {$schema_dicionario}.colunas c
            INNER JOIN {$schema_dicionario}.tabelas t
                ON t.id_tabela = c.id_tabela
            WHERE t.id_base = $1
            ORDER BY c.id_coluna
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao buscar as colunas: ' .
                pg_last_error($conn)
            );
        }


        // 3. Organizar os resultados
        $colunas = pg_fetch_all($resultado);

        if ($colunas === false) {
            $colunas = [];
        }


        // 4. Retornar os dados
        echo json_encode([
            'sucesso' => true,
            'colunas' => $colunas
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Busca as funções associadas à base.
 */
function buscarFuncoes(
    $conn,
    $id_base,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Buscar as funções associadas à base
        $sql = "
            SELECT DISTINCT
                f.id_funcao,
                f.nome,
                f.descricao
            FROM {$schema_dicionario}.funcoes f
            INNER JOIN {$schema_dicionario}.funcoes_bases fb
                ON fb.id_funcao = f.id_funcao
            WHERE fb.id_base = $1
            ORDER BY f.nome
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao buscar as funções: ' .
                pg_last_error($conn)
            );
        }


        // 3. Organizar os resultados
        $funcoes = pg_fetch_all($resultado);

        if ($funcoes === false) {
            $funcoes = [];
        }


        // 4. Retornar os dados
        echo json_encode([
            'sucesso' => true,
            'funcoes' => $funcoes
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Busca as funções que ainda não estão associadas à base.
 */
function buscarFuncoesDisponiveis(
    $conn,
    $id_base,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID da base
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Buscar funções ainda não vinculadas à base
        $sql = "
            SELECT
                f.id_funcao,
                f.nome,
                f.descricao
            FROM {$schema_dicionario}.funcoes f
            WHERE NOT EXISTS (
                SELECT 1
                FROM {$schema_dicionario}.funcoes_bases fb
                WHERE fb.id_funcao = f.id_funcao
                  AND fb.id_base = $1
            )
            ORDER BY f.nome
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao buscar as funções disponíveis: ' .
                pg_last_error($conn)
            );
        }


        // 3. Organizar os resultados
        $funcoes = pg_fetch_all($resultado);

        if ($funcoes === false) {
            $funcoes = [];
        }


        // 4. Retornar os dados
        echo json_encode([
            'sucesso' => true,
            'funcoes' => $funcoes
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Associa uma função existente a uma base.
 */
function adicionarFuncaoBase(
    $conn,
    $id_base,
    $id_funcao,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID da base
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }


        // 2. Validar o ID da função
        if (
            filter_var($id_funcao, FILTER_VALIDATE_INT) === false ||
            (int) $id_funcao <= 0
        ) {
            throw new Exception('O ID da função é inválido.');
        }

        $id_base = (int) $id_base;
        $id_funcao = (int) $id_funcao;


        // 3. Verificar se a função existe
        $sql = "
            SELECT id_funcao
            FROM {$schema_dicionario}.funcoes
            WHERE id_funcao = $1
            LIMIT 1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_funcao]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao verificar a função: ' .
                pg_last_error($conn)
            );
        }

        if (!pg_fetch_assoc($resultado)) {
            throw new Exception(
                'A função selecionada não foi encontrada.'
            );
        }


        // 4. Verificar se a função já está associada à base
        $sql = "
            SELECT 1
            FROM {$schema_dicionario}.funcoes_bases
            WHERE id_funcao = $1
              AND id_base = $2
            LIMIT 1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_funcao, $id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao verificar a associação da função: ' .
                pg_last_error($conn)
            );
        }

        if (pg_fetch_assoc($resultado)) {
            throw new Exception(
                'Essa função já está associada à base.'
            );
        }


        // 5. Criar a associação
        $sql = "
            INSERT INTO {$schema_dicionario}.funcoes_bases
                (id_funcao, id_base)
            VALUES
                ($1, $2)
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_funcao, $id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao associar a função à base: ' .
                pg_last_error($conn)
            );
        }


        // 6. Buscar os dados da função adicionada
        $sql = "
            SELECT
                id_funcao,
                nome,
                descricao
            FROM {$schema_dicionario}.funcoes
            WHERE id_funcao = $1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_funcao]
        );

        if (!$resultado) {
            throw new Exception(
                'Não foi possível recuperar os dados da função: ' .
                pg_last_error($conn)
            );
        }

        $funcao = pg_fetch_assoc($resultado);


        // 7. Retornar sucesso
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Função associada à base com sucesso.',
            'funcao' => $funcao
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Remove somente a associação entre uma função e uma base.
 *
 * A função permanece cadastrada na tabela funcoes.
 */
function removerFuncaoBase(
    $conn,
    $id_base,
    $id_funcao,
    $schema_dicionario
) {

    try {

        // 1. Validar o ID da base
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }


        // 2. Validar o ID da função
        if (
            filter_var($id_funcao, FILTER_VALIDATE_INT) === false ||
            (int) $id_funcao <= 0
        ) {
            throw new Exception('O ID da função é inválido.');
        }

        $id_base = (int) $id_base;
        $id_funcao = (int) $id_funcao;


        // 3. Remover somente o vínculo da função com a base
        $sql = "
            DELETE FROM {$schema_dicionario}.funcoes_bases
            WHERE id_funcao = $1
              AND id_base = $2
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_funcao, $id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao remover a associação da função: ' .
                pg_last_error($conn)
            );
        }


        // 4. Verificar se algum vínculo foi removido
        if (pg_affected_rows($resultado) === 0) {
            throw new Exception(
                'Essa função não está associada à base informada.'
            );
        }


        // 5. Retornar sucesso
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Função removida da base com sucesso.'
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


/**
 * Atualiza a tabela e todas as suas colunas
 * utilizando uma única transação.
 */
function atualizarDicionario(
    $conn,
    $id_base,
    $nome,
    $descricao,
    $colunas,
    $schema_dicionario
) {

    $transacao_iniciada = false;

    try {

        // 1. Validar o ID da base
        if (
            filter_var($id_base, FILTER_VALIDATE_INT) === false ||
            (int) $id_base <= 0
        ) {
            throw new Exception('O ID da base é inválido.');
        }

        $id_base = (int) $id_base;


        // 2. Validar os dados da tabela
        if (!is_string($nome) || trim($nome) === '') {
            throw new Exception(
                'O nome da tabela não pode ficar vazio.'
            );
        }

        if (!is_string($descricao)) {
            throw new Exception(
                'A descrição da tabela é inválida.'
            );
        }

        if (!is_array($colunas)) {
            throw new Exception(
                'Os dados das colunas são inválidos.'
            );
        }

        $nome = trim($nome);
        $descricao = trim($descricao);


        // 3. Buscar o ID da tabela do dicionário
        $sql = "
            SELECT id_tabela
            FROM {$schema_dicionario}.tabelas
            WHERE id_base = $1
            LIMIT 1
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [$id_base]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao consultar a tabela do dicionário: ' .
                pg_last_error($conn)
            );
        }

        $tabela = pg_fetch_assoc($resultado);

        if (!$tabela) {
            throw new Exception(
                'O dicionário dessa base não foi encontrado.'
            );
        }

        $id_tabela = $tabela['id_tabela'];


        // 4. Iniciar uma única transação
        if (!pg_query($conn, 'BEGIN')) {
            throw new Exception(
                'Não foi possível iniciar a transação.'
            );
        }

        $transacao_iniciada = true;


        // 5. Atualizar os dados da tabela
        $sql = "
            UPDATE {$schema_dicionario}.tabelas
            SET
                nome = $1,
                descricao = $2
            WHERE id_tabela = $3
        ";

        $resultado = pg_query_params(
            $conn,
            $sql,
            [
                $nome,
                $descricao,
                $id_tabela
            ]
        );

        if (!$resultado) {
            throw new Exception(
                'Erro ao atualizar a tabela: ' .
                pg_last_error($conn)
            );
        }


        // 6. Preparar atualização das colunas
        $sql = "
            UPDATE {$schema_dicionario}.colunas
            SET
                nome = $1,
                descricao = $2,
                nome_sql = $3
            WHERE id_coluna = $4
              AND id_tabela = $5
        ";


        // 7. Atualizar cada coluna
        foreach ($colunas as $coluna) {

            // Validar o ID da coluna
            if (
                !isset($coluna['id_coluna']) ||
                filter_var(
                    $coluna['id_coluna'],
                    FILTER_VALIDATE_INT
                ) === false ||
                (int) $coluna['id_coluna'] <= 0
            ) {
                throw new Exception(
                    'Foi recebido um ID de coluna inválido.'
                );
            }


            // Validar o nome
            if (
                !isset($coluna['nome']) ||
                !is_string($coluna['nome']) ||
                trim($coluna['nome']) === ''
            ) {
                throw new Exception(
                    'O nome de uma coluna não pode ficar vazio.'
                );
            }


            // Validar a descrição
            if (
                !isset($coluna['descricao']) ||
                !is_string($coluna['descricao'])
            ) {
                throw new Exception(
                    'A descrição de uma coluna é inválida.'
                );
            }


            // Validar o nome SQL
            if (
                !isset($coluna['nome_sql']) ||
                !is_string($coluna['nome_sql']) ||
                trim($coluna['nome_sql']) === ''
            ) {
                throw new Exception(
                    'O nome SQL de uma coluna não pode ficar vazio.'
                );
            }


            // Executar atualização
            $resultado = pg_query_params(
                $conn,
                $sql,
                [
                    trim($coluna['nome']),
                    trim($coluna['descricao']),
                    trim($coluna['nome_sql']),
                    (int) $coluna['id_coluna'],
                    $id_tabela
                ]
            );

            if (!$resultado) {
                throw new Exception(
                    'Erro ao atualizar uma coluna: ' .
                    pg_last_error($conn)
                );
            }

            if (pg_affected_rows($resultado) === 0) {
                throw new Exception(
                    'Uma das colunas não foi encontrada no dicionário.'
                );
            }

        }


        // 8. Confirmar todas as alterações
        if (!pg_query($conn, 'COMMIT')) {
            throw new Exception(
                'Erro ao confirmar a atualização do dicionário.'
            );
        }

        $transacao_iniciada = false;


        // 9. Retornar sucesso
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Dicionário atualizado com sucesso.'
        ], JSON_UNESCAPED_UNICODE);


    } catch (Throwable $e) {

        // Desfazer todas as alterações em caso de erro
        if ($transacao_iniciada) {
            pg_query($conn, 'ROLLBACK');
        }

        http_response_code(400);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);

    }

}


// Identificar a operação solicitada
$acao = $_POST['acao'] ?? '';

switch ($acao) {

    case 'buscarTabela':

        buscarTabela(
            $conn,
            $_POST['id_base'] ?? null,
            $schema_dicionario
        );

        break;


    case 'buscarColunas':

        buscarColunas(
            $conn,
            $_POST['id_base'] ?? null,
            $schema_dicionario
        );

        break;


    case 'buscarFuncoes':

        buscarFuncoes(
            $conn,
            $_POST['id_base'] ?? null,
            $schema_dicionario
        );

        break;


    case 'buscarFuncoesDisponiveis':

        buscarFuncoesDisponiveis(
            $conn,
            $_POST['id_base'] ?? null,
            $schema_dicionario
        );

        break;


    case 'adicionarFuncaoBase':

        adicionarFuncaoBase(
            $conn,
            $_POST['id_base'] ?? null,
            $_POST['id_funcao'] ?? null,
            $schema_dicionario
        );

        break;


    case 'removerFuncaoBase':

        removerFuncaoBase(
            $conn,
            $_POST['id_base'] ?? null,
            $_POST['id_funcao'] ?? null,
            $schema_dicionario
        );

        break;


    case 'atualizarDicionario':

        $colunas = json_decode(
            $_POST['colunas'] ?? '',
            true
        );

        atualizarDicionario(
            $conn,
            $_POST['id_base'] ?? null,
            $_POST['nome'] ?? null,
            $_POST['descricao'] ?? null,
            $colunas,
            $schema_dicionario
        );

        break;


    default:

        // Criação do dicionário
        criarDicionario(
            $conn,
            $_POST['id_base'] ?? null,
            $schema_bases_fontes,
            $schema_dicionario,
            $schema_dados
        );

        break;

}

?>