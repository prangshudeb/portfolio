    </main>
  </div>
</div>
<script>
(function(){
  const trigger = document.getElementById('profileTrigger');
  const dropdown = document.getElementById('profileDropdown');
  if (trigger && dropdown) {
    window.toggleProfileMenu = function(){ dropdown.classList.toggle('open'); };
    document.addEventListener('click', function(e){ if (!trigger.contains(e.target) && !dropdown.contains(e.target)) dropdown.classList.remove('open'); });
    document.addEventListener('keydown', function(e){ if (e.key === 'Escape') dropdown.classList.remove('open'); });
  }
  const toggle = document.getElementById('sidebarToggle');
  const shell = document.getElementById('adminShell');
  if (toggle && shell) {
    if (localStorage.getItem('adminSidebarCollapsed') === '1') shell.classList.add('sidebar-collapsed');
    toggle.addEventListener('click', function(){
      shell.classList.toggle('sidebar-collapsed');
      localStorage.setItem('adminSidebarCollapsed', shell.classList.contains('sidebar-collapsed') ? '1' : '0');
    });
  }
})();
</script>
</body>
</html>
