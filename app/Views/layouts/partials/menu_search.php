<?php
/**
 * ========================================================================
 * FILE:        menu_search.php
 * PROJECT:     BPDD - Basilan Provincial Development Data Bank
 * DESCRIPTION: Client-side filter for the sidebar's "Search menu" field.
 *              Copied from PGBIS's menu/js/menu_search.php.
 * LOCATION:    app/Views/layouts/partials/
 * ========================================================================
 */
?>
<script>
/**
 * Sidebar Menu Search Functionality
 * Filters menu items client-side based on user input
 * Works with AdminLTE 3 treeview menus (Bootstrap 5 compatible)
 */

(function() {
  'use strict';

  // Initialize when DOM is ready
  document.addEventListener('DOMContentLoaded', function() {
    initMenuSearch();
  });

  function initMenuSearch() {
    var searchInput = document.getElementById('menuSearchInput');
    var searchBtn   = document.getElementById('menuSearchBtn');
    var menuContainer = document.getElementById('sidebarMenu');

    if (!searchInput || !menuContainer) return;

    // Search on input (real-time filtering)
    searchInput.addEventListener('input', function(e) {
      var query = e.target.value.trim().toLowerCase();
      filterMenu(query, menuContainer);
    });

    // Search on button click
    if (searchBtn) {
      searchBtn.addEventListener('click', function() {
        var query = searchInput.value.trim().toLowerCase();
        filterMenu(query, menuContainer);
        searchInput.focus();
      });
    }

    // Clear search on Escape key
    searchInput.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        searchInput.value = '';
        filterMenu('', menuContainer);
        searchInput.blur();
      }
    });
  }

  /**
   * Filter menu items based on search query
   * @param {string} query - Search term
   * @param {HTMLElement} container - Menu container element
   */
  function filterMenu(query, container) {
    var navItems = container.querySelectorAll(':scope > li.nav-item, :scope > li.nav-header');
    var hasResults = false;

    navItems.forEach(function(item) {
      var isHeader = item.classList.contains('nav-header');

      // Headers are decided after their items (below), once those are shown or hidden.
      if (isHeader) {
        return;
      }

      // Regular nav items
      var match = matchesQuery(item, query);

      if (query === '') {
        // Reset: show all, collapse treeviews
        item.style.display = '';
        item.classList.remove('menu-open');
        var treeview = item.querySelector('ul.nav-treeview');
        if (treeview) {
          treeview.style.display = 'none';
        }
        // Show all children
        var children = item.querySelectorAll('li.nav-item');
        children.forEach(function(child) {
          child.style.display = '';
        });
      } else if (match.found) {
        // Match found: show item, expand treeviews to reveal matches
        item.style.display = '';
        hasResults = true;

        if (match.inChild) {
          // Match is in a child - expand parent treeview
          item.classList.add('menu-open');
          var treeview = item.querySelector('ul.nav-treeview');
          if (treeview) {
            treeview.style.display = 'block';
          }
        }
      } else {
        // No match: hide item
        item.style.display = 'none';
      }
    });

    // A header shows when the query is empty or something under it (up to the next header) matched.
    container.querySelectorAll(':scope > li.nav-header').forEach(function(header) {
      var visible = query === '';
      for (var el = header.nextElementSibling; !visible && el && !el.classList.contains('nav-header'); el = el.nextElementSibling) {
        if (el.classList.contains('nav-item') && el.style.display !== 'none') visible = true;
      }
      header.style.display = visible ? '' : 'none';
    });

    // Show "no results" message if needed
    updateNoResultsMessage(container, hasResults, query);
  }

  /**
   * Check if a menu item matches the search query
   * @param {HTMLElement} item - Nav item element
   * @param {string} query - Search term
   * @returns {Object} - {found: boolean, inChild: boolean}
   */
  function matchesQuery(item, query) {
    if (query === '') return { found: true, inChild: false };

    // Check main link text
    var link = item.querySelector(':scope > a.nav-link');
    if (link) {
      var text = link.textContent.trim().toLowerCase();
      if (text.indexOf(query) !== -1) {
        return { found: true, inChild: false };
      }
    }

    // Check child items
    var children = item.querySelectorAll('ul.nav-treeview li.nav-item');
    var childMatch = false;
    children.forEach(function(child) {
      var childLink = child.querySelector('a.nav-link');
      if (childLink) {
        var childText = childLink.textContent.trim().toLowerCase();
        if (childText.indexOf(query) !== -1) {
          child.style.display = '';
          childMatch = true;
        } else {
          child.style.display = 'none';
        }
      }
    });

    return { found: childMatch, inChild: childMatch };
  }

  /**
   * Show/hide "no results" message
   */
  function updateNoResultsMessage(container, hasResults, query) {
    var existingMsg = document.getElementById('menuSearchNoResults');

    if (query !== '' && !hasResults) {
      if (!existingMsg) {
        var msg = document.createElement('li');
        msg.id = 'menuSearchNoResults';
        msg.className = 'nav-item text-center py-3';
        msg.innerHTML = '<span class="text-muted" style="font-size: 0.85rem;"><i class="fas fa-search mr-2"></i>No menu items found</span>';
        container.appendChild(msg);
      }
    } else if (existingMsg) {
      existingMsg.remove();
    }
  }

})();
</script>