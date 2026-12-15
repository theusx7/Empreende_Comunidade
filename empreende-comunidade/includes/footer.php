</main>
<footer class="rodape">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-5">
        <p class="marca h5 mb-2"><i class="bi bi-flower1"></i> Empreende Comunidade</p>
        <p>Da habilidade à renda. Um projeto de extensão universitária que aproxima universidade, comunidade e pequenos empreendedores.</p>
      </div>
      <div class="col-6 col-lg-3">
        <p class="fw-semibold">Navegação</p>
        <ul class="list-unstyled">
          <li><a href="<?= esc(url('sobre.php')) ?>">Sobre o projeto</a></li>
          <li><a href="<?= esc(url('vitrine.php')) ?>">Empreendedores</a></li>
          <li><a href="<?= esc(url('cadastro.php')) ?>">Cadastrar meu negócio</a></li>
          <li><a href="<?= esc(url('entrar.php')) ?>">Área do empreendedor</a></li>
        </ul>
      </div>
      <div class="col-6 col-lg-4">
        <p class="fw-semibold">Contato</p>
        <ul class="list-unstyled">
          <?php if (CONTATO_EMAIL): ?><li><i class="bi bi-envelope"></i> <?= esc(CONTATO_EMAIL) ?></li><?php endif; ?>
          <?php if (CONTATO_INSTAGRAM): ?><li><i class="bi bi-instagram"></i> <?= esc(CONTATO_INSTAGRAM) ?></li><?php endif; ?>
          <li><a href="#" data-bs-toggle="modal" data-bs-target="#privacidade">Política de privacidade</a></li>
        </ul>
      </div>
    </div>
  </div>
</footer>
<div class="modal fade" id="privacidade" tabindex="-1" aria-labelledby="privTitulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title h5" id="privTitulo">Política de privacidade</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
    <div class="modal-body">
      <p>Coletamos somente os dados necessários para gerenciar seu cadastro e acompanhar sua participação no projeto.</p>
      <p>Nome, telefone, fotos e informações do seu negócio só aparecem no site com a sua autorização.</p>
      <p>Você pode pedir a correção ou a exclusão dos seus dados a qualquer momento, falando com a equipe do projeto.</p>
    </div>
  </div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
