    </div>
    <footer class="bg-light text-center text-muted py-3 mt-5">
        <div class="container">
            <small>&copy; <?php echo date('Y'); ?> Hôpital - Système de Gestion des Consultations</small>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Fonction pour confirmer avant suppression
        function confirmDelete(message) {
            return confirm(message || 'Êtes-vous sûr de vouloir effectuer cette action ?');
        }
    </script>
</body>
</html>