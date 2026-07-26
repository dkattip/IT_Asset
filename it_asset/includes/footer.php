<?php if (isLoggedIn()): ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        var APP_BASE = '<?php 
            $depth2 = count(explode('/', trim(dirname($_SERVER['SCRIPT_NAME']), '/'))) - 1;
            echo str_repeat('../', $depth2);
        ?>';
        
        function confirmDelete(url) {
            if (confirm('Are you sure you want to delete this item?\n\nThis action cannot be undone.')) {
                var form = document.createElement('form');
                form.method = 'POST';
                form.action = url;
                
                var csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = 'csrf_token';
                csrfInput.value = '<?php echo htmlspecialchars(generateCSRFToken()); ?>';
                form.appendChild(csrfInput);
                
                var methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';
                form.appendChild(methodInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function checkNotifications() {
            fetch(APP_BASE + 'api/notifications.php?action=count', {
                    headers: {'X-Requested-With': 'XMLHttpRequest'}
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var badge = document.querySelector('.notif-badge');
                    if (badge && data.count !== undefined) {
                        if (data.count > 0) {
                            badge.textContent = data.count;
                            badge.style.display = 'inline-block';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                })
                .catch(function() {});
        }
        
        checkNotifications();
        setInterval(checkNotifications, 30000);
    </script>
</body>
</html>
