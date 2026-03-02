        </div>
    </div>

    <script src="../../assets/js/main.js"></script>
    <script>
        // Mobile sidebar toggle
        document.getElementById('sidebar-toggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('active');
        });

        // Dropdown toggles
        document.getElementById('notifications-btn').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('notifications-dropdown').classList.toggle('hidden');
            document.getElementById('user-menu-dropdown').classList.add('hidden');
        });

        document.getElementById('user-menu-btn').addEventListener('click', function(e) {
            e.stopPropagation();
            document.getElementById('user-menu-dropdown').classList.toggle('hidden');
            document.getElementById('notifications-dropdown').classList.add('hidden');
        });

        // Close dropdowns when clicking outside
        document.addEventListener('click', function() {
            document.getElementById('notifications-dropdown').classList.add('hidden');
            document.getElementById('user-menu-dropdown').classList.add('hidden');
        });

        // Prevent dropdown close when clicking inside
        document.querySelectorAll('#notifications-dropdown, #user-menu-dropdown').forEach(el => {
            el.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        });

        // Toast notification function
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 px-4 py-2 rounded-md shadow-md text-white ${
                type === 'success' ? 'bg-green-500' : 
                type === 'error' ? 'bg-red-500' :
                type === 'warning' ? 'bg-yellow-500' :
                'bg-blue-500'
            }`;
            toast.textContent = message;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        // Add animations to elements
        document.querySelectorAll('.animate-fadeIn').forEach((el, index) => {
            el.style.animationDelay = `${index * 0.1}s`;
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.bg-green-100, .bg-red-100, .bg-yellow-100').forEach(alert => {
                alert.style.display = 'none';
            });
        }, 5000);

        // Student-specific functionality
        function toggleAttendanceDetails(element) {
            const details = element.nextElementSibling;
            details.classList.toggle('hidden');
        }

        // Exam countdown timer (example)
        function startExamCountdown(examDate, examName) {
            const examTime = new Date(examDate).getTime();
            const timerElement = document.getElementById('exam-countdown');
            
            if (timerElement) {
                const countdown = setInterval(function() {
                    const now = new Date().getTime();
                    const distance = examTime - now;
                    
                    if (distance < 0) {
                        clearInterval(countdown);
                        timerElement.innerHTML = "Exam started!";
                        return;
                    }
                    
                    const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    
                    timerElement.innerHTML = `${examName}: ${days}d ${hours}h remaining`;
                }, 1000);
            }
        }
    </script>
</body>
</html>