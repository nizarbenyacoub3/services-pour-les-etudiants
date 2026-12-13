
    </main>
    <!-- Fin admin-content -->

    <footer class="admin-footer">
        <p>
            &copy; <?= date('Y') ?> Services pour les étudiants.
            Tous droits réservés.
        </p>
    </footer>

</div>
<!-- Fin admin-main -->

</div>
<!-- Fin admin-layout -->

<!-- JavaScript Bootstrap -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- JavaScript du tableau de bord -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script src="<?= e($basePath . '/assets/js/dashboard.js') ?>"></script>

</body>
</html>
