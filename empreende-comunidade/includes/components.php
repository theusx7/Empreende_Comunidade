<?php

function card_negocio(array $negocio, string $rotulo = 'Conhecer negócio'): string
{
    if ($negocio['imagem']) {
        $imagem = '<img class="img-card" src="' . esc(url('uploads/' . $negocio['imagem'])) . '" alt="" loading="lazy">';
    } else {
        $imagem = '<div class="img-card img-ph" aria-hidden="true"><i class="bi bi-shop"></i></div>';
    }

    $html = '<div class="col-md-6 col-lg-4"><article class="cartao cartao-neg d-flex flex-column">';
    $html .= $imagem;
    $html .= '<span class="selo mt-3">' . esc($negocio['categoria']) . '</span>';
    $html .= '<h3 class="h5 mt-2">' . esc($negocio['nome']) . '</h3>';
    $html .= '<p class="text-muted flex-grow-1">' . esc($negocio['descricao_curta']) . '</p>';

    if ($negocio['regiao']) {
        $html .= '<p class="small mb-3"><i class="bi bi-geo-alt"></i> ' . esc($negocio['regiao']) . '</p>';
    }

    $html .= '<a class="btn btn-outline-primary align-self-start" href="' . esc(url('vitrine.php?id=' . (int) $negocio['id'])) . '">' . esc($rotulo) . '</a>';
    $html .= '</article></div>';

    return $html;
}

function campo(string $nome, string $rotulo, array $valores, array $erros, string $tipo = 'text', bool $obrigatorio = true): string
{
    $valor = esc($valores[$nome] ?? '');
    $classe_erro = isset($erros[$nome]) ? ' is-invalid' : '';
    $required = $obrigatorio ? ' required' : '';

    if ($tipo === 'textarea') {
        $input = "<textarea class=\"form-control$classe_erro\" id=\"$nome\" name=\"$nome\" rows=\"3\"$required>$valor</textarea>";
    } else {
        $input = "<input type=\"$tipo\" class=\"form-control$classe_erro\" id=\"$nome\" name=\"$nome\" value=\"$valor\"$required>";
    }

    $html = '<div class="mb-3"><label class="form-label" for="' . $nome . '">' . esc($rotulo);
    if (!$obrigatorio) {
        $html .= ' <span class="text-muted fw-normal">(opcional)</span>';
    }
    $html .= '</label>' . $input;

    if (isset($erros[$nome])) {
        $html .= '<div class="invalid-feedback">' . esc($erros[$nome]) . '</div>';
    }

    return $html . '</div>';
}
