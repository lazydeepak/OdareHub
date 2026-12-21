<!-- print styles: @media print exception follows the approved ProductionPlans print pattern -->
<style>
  @page {
    size: A4 portrait;
    margin: 10mm;
  }

  @media print {
    .no-print {
      display: none !important;
    }

    .card {
      border: 0 !important;
      box-shadow: none !important;
      padding: 0 !important;
      margin: 0 0 8mm 0 !important;
    }

    .print-table th,
    .print-table td {
      border: 1px solid #999 !important;
      padding: 3px 5px !important;
      font-size: 10px !important;
    }

    .print-table tr {
      page-break-inside: avoid;
    }
  }

  .print-meta {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 6px 18px;
  }

  .print-table {
    width: 100%;
    border-collapse: collapse;
  }

  .print-table th,
  .print-table td {
    border: 1px solid #ddd;
    padding: 4px 6px;
    text-align: left;
    vertical-align: top;
  }
</style>
