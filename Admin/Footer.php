</div>
<footer class="content-footer footer bg-footer-theme">
    <div class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
        <div class="mb-2 mb-md-0">
            ©
            <script>
                document.write(new Date().getFullYear());
            </script>
            , Designed & Develoepd By
            <a href="" target="_blank" class="footer-link fw-bolder">PathSeeper</a>
        </div>

    </div>
</footer>

<div class="content-backdrop fade"></div>
</div>
</div>
</div>

<div class="layout-overlay layout-menu-toggle"></div>
</div>

<script src="assets/vendor/libs/jquery/jquery.js"></script>
<script src="assets/vendor/libs/popper/popper.js"></script>
<script src="assets/vendor/js/bootstrap.js"></script>
<script src="assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js"></script>
<script src="assets/vendor/js/menu.js"></script>
<script src="assets/vendor/libs/apex-charts/apexcharts.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/dashboards-analytics.js"></script>
<script async defer src="https://buttons.github.io/buttons.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

<script>
    function logout() {
        if (confirm('Are you sure you want to logout?')) {
            window.location.href = '../logout.php';
        }
    }

    window.history.pushState(null, null, window.location.href);
    window.onpopstate = function() {
        window.history.go(1);
    };

    function updateNotifications() {
        fetch('get_notifications.php')
            .then(response => response.json())
            .then(data => {
                if (data.count > 0) {
                    // Update badge count
                    const badge = document.querySelector('.badge-notifications');
                    if (badge) {
                        badge.textContent = data.count;
                    } else {
                        // Create badge if it doesn't exist
                        const bellIcon = document.querySelector('.nav-link[data-bs-toggle="dropdown"]');
                        if (bellIcon) {
                            const newBadge = document.createElement('span');
                            newBadge.className = 'badge bg-danger rounded-pill badge-notifications';
                            newBadge.textContent = data.count;
                            bellIcon.appendChild(newBadge);
                        }
                    }
                } else {
                    // Remove badge if no notifications
                    const badge = document.querySelector('.badge-notifications');
                    if (badge) {
                        badge.remove();
                    }
                }
            })
            .catch(error => console.error('Error fetching notifications:', error));
    }

    // Update every 30 seconds
    setInterval(updateNotifications, 30000);

    // Also update when the dropdown is opened
    document.addEventListener('DOMContentLoaded', function() {
        const notificationDropdown = document.querySelector('.dropdown-notification .dropdown-toggle');
        if (notificationDropdown) {
            notificationDropdown.addEventListener('click', function() {
                setTimeout(updateNotifications, 100);
            });
        }
    });
</script>
</body>

</html>