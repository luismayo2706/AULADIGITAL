  </main>

  <footer class="pie">
    <div class="contenedor">
      <div class="pie__grid">
        <div>
          <div class="pie__marca">
            <img src="<?= e(asset('assets/img/logo-cobach-guerrero-blanco.png')) ?>" alt="" class="pie__logo">
            <div>
              <strong>AULA DIGITAL UNOi</strong>
              <span>COBACH Guerrero · Plantel 16 Acapulco</span>
            </div>
          </div>
          <p>Plataforma educativa de acompañamiento académico del Colegio de Bachilleres del Estado de Guerrero, Plantel 16 Acapulco, para el seguimiento de metas, avances y alcances del alumnado.</p>
        </div>
        <div>
          <h3>Plataforma</h3>
          <ul>
            <li><a href="#materias">Materias</a></li>
            <li><a href="#profesora">Profesora</a></li>
            <li><a href="#como-funciona">Cómo funciona</a></li>
            <li><a href="<?= e(url('registro.php')) ?>">Crear cuenta de alumno</a></li>
            <li><a href="<?= e(url('login.php')) ?>">Iniciar sesión</a></li>
          </ul>
        </div>
        <div>
          <h3>Institución</h3>
          <ul>
            <li>Colegio de Bachilleres del Estado de Guerrero</li>
            <li>Plantel 16 Acapulco</li>
            <li>Acapulco de Juárez, Guerrero, México</li>
            <li>Ciclo escolar <?= e(config('ciclo_escolar')) ?></li>
          </ul>
        </div>
      </div>
      <div class="pie__base">
        <span>© <?= date('Y') ?> AULA DIGITAL UNOi · COBACH Guerrero · Plantel 16 Acapulco. Todos los derechos reservados.</span>
        <span>Profra. Ma. Ada Galeana Bautista · Plataforma de uso educativo</span>
      </div>
    </div>
  </footer>

  <script src="<?= e(asset('assets/js/app.js')) ?>" defer></script>
</body>
</html>
