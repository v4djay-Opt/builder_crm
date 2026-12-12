// BuilderCRM asset bundle. Livewire injects its own runtime (Alpine included).
// Chart.js and SortableJS are imported by module-specific bundles as needed.
import Chart from 'chart.js/auto';
import Sortable from 'sortablejs';

window.CrmChart = Chart;
window.CrmSortable = Sortable;
