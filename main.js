document.addEventListener("DOMContentLoaded", () => {

  // إعداد الرسم البياني أول مرة
  const ctx = document.getElementById('attendanceChart').getContext('2d');
  const rows = document.querySelectorAll('#attendance-table tbody tr');
  const labels = Array.from(rows).map(row => row.querySelectorAll('td')[1].innerText);

  const getAbsentCount = (row) => {
    const checkboxes = row.querySelectorAll('.attendance-checkbox');
    let total = checkboxes.length, present = 0;
    checkboxes.forEach(cb => { if(cb.checked) present++; });
    return total - present;
  };

  const getPresentCount = (row) => {
    const checkboxes = row.querySelectorAll('.attendance-checkbox');
    let present = 0;
    checkboxes.forEach(cb => { if(cb.checked) present++; });
    return present;
  };

  let absentData = Array.from(rows).map(row => getAbsentCount(row));
  let presentData = Array.from(rows).map(row => getPresentCount(row));

  const attendanceChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [
        { label: 'Absences', data: absentData, backgroundColor: '#f28c8c' },
        { label: 'Present', data: presentData, backgroundColor: '#d4edda' }
      ]
    },
    options: {
      responsive: true,
      plugins: {
        legend: { position: 'top' },
        title: { display: true, text: 'Attendance Summary' }
      }
    }
  });

  // تحديث الصفوف والملاحظات عند التغيير
  document.querySelectorAll('.attendance-checkbox').forEach(cb => {
    cb.addEventListener('change', function(){
      const student = this.dataset.student;
      const session = this.dataset.session;
      const status = this.checked ? 1 : 0;

      // تحديث الباكند
      fetch("index.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `action=update_attendance&student_id=${student}&session_number=${session}&status=${status}`
      }).then(res => {
        // تحديث الصف والملاحظة
        const row = this.closest('tr');
        const abs = getAbsentCount(row);
        const pres = getPresentCount(row);

        // تحديث لون الصف
        if(abs < 3) row.style.backgroundColor = '#d4edda';
        else if(abs <= 4) row.style.backgroundColor = '#fff3cd';
        else row.style.backgroundColor = '#f8d7da';

        // تحديث الملاحظة
        const noteCell = row.querySelectorAll('td')[2 + row.querySelectorAll('.attendance-checkbox').length];
        if(abs < 3) noteCell.innerText = "Good attendance – Excellent participation";
        else if(abs <=4) noteCell.innerText = "Warning – attendance low";
        else noteCell.innerText = "Excluded – too many absences";

        // تحديث الرسم البياني
        const index = Array.from(rows).indexOf(row);
        attendanceChart.data.datasets[0].data[index] = abs;
        attendanceChart.data.datasets[1].data[index] = pres;
        attendanceChart.update();
      });
    });
  });

});
