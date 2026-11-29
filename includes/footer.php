    </main>
  </div>
</div>
<script src="assets/js/comun.js"></script>
<?php foreach (($scripts ?? []) as $s): ?>
<script src="assets/js/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
