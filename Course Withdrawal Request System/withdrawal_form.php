<?php
session_start();
require_once __DIR__ . '/config.php';

// 1. Check Login
if (!isset($_SESSION['student'])) {
    header('Location: student_login.php');
    exit;
}

$student_session = $_SESSION['student'];
$student_internal_id = 0;

// 2. Get Internal Student ID
if (isset($pdo)) {
    $stmt = $pdo->prepare("SELECT id FROM students WHERE student_id = ?");
    $stmt->execute([$student_session['student_id']]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $student_internal_id = $row['id'];
} elseif (isset($mysqli)) {
    $stmt = $mysqli->prepare("SELECT id FROM students WHERE student_id = ?");
    $stmt->bind_param("s", $student_session['student_id']);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $student_internal_id = $row['id'];
}

// 3. Fetch ALL Enrolled Subjects
$enrollments = [];
$query = "
    SELECT 
        e.enrollment_id, 
        c.course_code, 
        c.course_name, 
        e.instructor, 
        e.semester, 
        e.status
    FROM enrollments e 
    JOIN courses c ON e.course_id = c.course_id 
    WHERE e.student_id = ? AND e.status = 'enrolled'
    ORDER BY e.date_enrolled DESC
";

if (isset($pdo)) {
    $stmt = $pdo->prepare($query);
    $stmt->execute([$student_internal_id]);
    $enrollments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif (isset($mysqli)) {
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("i", $student_internal_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $enrollments[] = $row;
    }
}

$pre_selected_id = isset($_GET['enrollment_id']) ? intval($_GET['enrollment_id']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Course Withdrawal Request</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
  <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script>
  <style>
    input[type="checkbox"]:checked {
        background-color: #dc2626;
        border-color: #dc2626;
    }
    input[type="checkbox"]:checked + div {
        border-color: #ef4444;
        background-color: #fef2f2;
    }
    /* Modal Animation */
    .modal-animate {
        animation: modalFadeIn 0.3s ease-out forwards;
    }
    @keyframes modalFadeIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
  </style>
</head>
<body class="min-h-screen" style="background: linear-gradient(135deg, #ff4d4d 0%, #ff6666 50%, #ff9999 100%);">

  <nav class="bg-white shadow-md py-5 px-10 flex justify-between items-center">
    <div class="flex items-center space-x-3">
      <span class="text-3xl">🎓</span>
      <span class="text-2xl font-semibold text-red-800">Student Dashboard</span>
    </div>
    <div class="flex space-x-3">
      <a href="student_dashboard.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-red-400 to-red-600 hover:from-red-500 hover:to-red-700 transition">🏠 Home</a>
      <a href="view_subjects.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-red-500 to-red-700 hover:from-red-600 hover:to-red-800 transition">📚 Enrolled Subjects</a>
      <a href="withdrawal_history.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-red-700 to-red-500 hover:from-red-800 hover:to-red-600 transition">🕘 Withdrawal History</a>
      <a href="withdrawal_form.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-900 transition">📄 Withdrawal Form</a>
      <a href="student_profile.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-red-700 to-red-800 hover:from-red-800 hover:to-red-900 transition">👤 Profile</a>
      <a href="student_logout.php" class="text-white font-semibold px-4 py-2 rounded-md bg-gradient-to-r from-[#b30000] to-[#ff4d4d] hover:from-[#ff1a1a] hover:to-[#ff6666] transition">🚪 Logout</a>
    </div>
  </nav>

  <div class="container mx-auto px-4 py-8">
    <header class="text-center mb-12" data-aos="fade-down">
      <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">Course Withdrawal Request</h1>
      <p class="text-xl text-white opacity-90">Select one or more subjects to withdraw</p>
    </header>

    <div class="max-w-5xl mx-auto"> 
      <div class="bg-white rounded-xl shadow-2xl p-8 hover:scale-[1.01] transition-transform duration-300" data-aos="fade-up">
        
        <div class="flex items-center mb-6 border-b pb-4">
          <i data-feather="check-square" class="text-red-600 mr-3 w-8 h-8"></i>
          <h2 class="text-2xl font-bold text-gray-800">Step 1: Select Subject(s)</h2>
        </div>

        <form id="withdrawalForm" action="process_withdrawal.php" method="POST">
            
          <div class="mb-10 overflow-x-auto">
            <?php if(empty($enrollments)): ?>
                <div class="p-4 mb-4 text-sm text-red-800 rounded-lg bg-red-50" role="alert">
                  <span class="font-medium">No active enrollments found!</span> You have no subjects currently available for withdrawal.
                </div>
            <?php else: ?>
                <table class="w-full text-sm text-center text-gray-500 border border-gray-300 rounded-lg">
                    <thead class="text-xs text-white uppercase bg-red-700">
                        <tr>
                            <th scope="col" class="px-6 py-3 w-16 border-r border-red-500 text-center">Select</th>
                            <th scope="col" class="px-6 py-3 border-r border-red-500 text-center">Course Code</th>
                            <th scope="col" class="px-6 py-3 border-r border-red-500 text-center">Course Name</th>
                            <th scope="col" class="px-6 py-3 border-r border-red-500 text-center">Instructor</th>
                            <th scope="col" class="px-6 py-3 text-center">Semester</th>
                        </tr>
                    </thead>
                    <tbody id="subjectTableBody">
                        <?php foreach($enrollments as $row): 
                            $isChecked = ($row['enrollment_id'] == $pre_selected_id) ? 'checked' : '';
                            $rowClass = $isChecked ? 'bg-red-50' : 'bg-white hover:bg-gray-50';
                            $instructorName = !empty($row['instructor']) ? $row['instructor'] : 'TBA';
                            $borderClass = $isChecked ? "border-b border-red-300" : "border-b border-gray-300";
                        ?>
                        <tr class="<?= $borderClass ?> cursor-pointer transition-colors duration-200 <?= $rowClass ?>" onclick="toggleRow(this)">
                            <td class="px-6 py-4 border-r border-gray-300 text-center">
                                <input type="checkbox" name="enrollment_ids[]" value="<?= $row['enrollment_id'] ?>" <?= $isChecked ?> 
                                       class="w-5 h-5 text-red-600 bg-gray-100 border-gray-300 rounded focus:ring-red-500 cursor-pointer pointer-events-none">
                            </td>
                            <td class="px-6 py-4 font-bold text-gray-900 border-r border-gray-300 text-center course-code"><?= htmlspecialchars($row['course_code']) ?></td>
                            <td class="px-6 py-4 text-gray-900 border-r border-gray-300 text-center course-name"><?= htmlspecialchars($row['course_name']) ?></td>
                            <td class="px-6 py-4 border-r border-gray-300 text-center instructor-name"><?= htmlspecialchars($instructorName) ?></td>
                            <td class="px-6 py-4 text-center"><?= htmlspecialchars($row['semester']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
          </div>

          <div class="space-y-6">
            <div class="flex items-center mb-4 border-b pb-2 mt-8">
                <i data-feather="edit-3" class="text-red-600 mr-3 w-6 h-6"></i>
                <h2 class="text-xl font-bold text-gray-800">Step 2: Withdrawal Details</h2>
            </div>

            <div class="space-y-5">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Date of Request</label>
                    <input type="text" value="<?= date('F j, Y') ?>" readonly 
                        class="w-full bg-gray-100 border border-gray-300 text-gray-700 font-semibold text-sm rounded-lg block p-3 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Reason for Withdrawal</label>
                    <select id="reason" name="reason" required onchange="toggleOtherReason()"
                        class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-red-500 focus:border-red-500 block p-3 transition-shadow hover:shadow-md">
                    <option value="">-- Select a Reason --</option>
                    <option value="Personal Reasons">Personal Reasons</option>
                    <option value="Academic Difficulties">Academic Difficulties</option>
                    <option value="Health Issues">Health Issues</option>
                    <option value="Financial Reasons">Financial Reasons</option>
                    <option value="Other">Other (Please Specify)</option>
                    </select>
                </div>

                <div id="otherReasonContainer" class="hidden transition-all duration-300">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Please Specify Reason</label>
                    <textarea id="otherReason" name="otherReason" rows="2" class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-red-500 focus:border-red-500 block p-3 shadow-sm"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Additional Information (Optional)</label>
                    <textarea id="additionalInfo" name="additionalInfo" rows="3" class="w-full bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-red-500 focus:border-red-500 block p-3 shadow-sm" placeholder="Any extra details..."></textarea>
                </div>
            </div>
          </div>

          <div class="my-8 bg-red-50 p-4 rounded-lg border border-red-100">
            <div class="flex items-start">
              <input id="agreement" name="agreement" type="checkbox" required class="w-5 h-5 text-red-600 bg-gray-100 border-gray-300 rounded focus:ring-red-500 mt-1 cursor-pointer">
              <label for="agreement" class="ml-3 text-sm font-medium text-gray-700 cursor-pointer">
                I understand that submitting this request does not guarantee approval. I accept responsibility for any academic consequences.
              </label>
            </div>
          </div>

          <div class="flex justify-center">
            <button type="button" onclick="showConfirmationModal()" class="text-white bg-gradient-to-r from-red-600 to-red-800 hover:from-red-700 hover:to-red-900 focus:ring-4 focus:ring-red-300 font-bold rounded-lg text-sm px-10 py-3 text-center transition-all shadow-lg transform hover:-translate-y-1">
              Submit Withdrawal Request
            </button>
          </div>

        </form>
      </div>
    </div>
  </div>

  <div id="confirmModal" class="hidden fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900 bg-opacity-70 transition-opacity backdrop-blur-sm"></div>
    <div class="flex items-center justify-center min-h-screen px-4 p-6">
      <div class="modal-animate relative bg-white rounded-2xl shadow-2xl transform transition-all w-full sm:max-w-2xl flex flex-col overflow-hidden">
        
        <div class="bg-red-50 px-8 py-6 border-b border-red-100 flex flex-col items-center justify-center">
            <div class="h-16 w-16 rounded-full bg-red-100 flex items-center justify-center mb-3 shadow-sm">
              <i data-feather="alert-circle" class="text-red-600 h-8 w-8"></i>
            </div>
            <h3 class="text-2xl font-extrabold text-gray-800 tracking-tight" id="modal-title">Confirm Withdrawal</h3>
            <p class="text-sm text-gray-500 mt-1">Please review the details below before proceeding.</p>
        </div>
        
        <div class="px-8 py-6">
            <div class="mb-6">
                <h4 class="text-sm font-bold text-gray-500 uppercase tracking-wide mb-3">Selected Subjects</h4>
                <div class="bg-gray-50 rounded-xl border border-gray-200 overflow-hidden">
                    <ul id="modalSubjectList" class="divide-y divide-gray-200 text-gray-700">
                        </ul>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 bg-white">
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-100">
                    <span class="block text-xs font-bold text-gray-400 uppercase">Date of Request</span>
                    <span class="block text-lg font-bold text-gray-800 mt-1"><?= date('F j, Y') ?></span>
                </div>
                <div class="bg-gray-50 p-4 rounded-lg border border-gray-100">
                    <span class="block text-xs font-bold text-gray-400 uppercase">Reason</span>
                    <span id="modalReason" class="block text-lg font-medium text-gray-800 mt-1 truncate"></span>
                </div>
            </div>
            
            <div class="mt-6 flex items-start p-4 bg-orange-50 rounded-lg border border-orange-100">
                <i data-feather="info" class="text-orange-500 h-5 w-5 mt-0.5 mr-3 flex-shrink-0"></i>
                <p class="text-sm text-orange-700 font-medium">
                    By confirming, you acknowledge that this request will be sent for administrative approval. This action cannot be undone immediately.
                </p>
            </div>
        </div>

        <div class="bg-gray-50 px-8 py-5 sm:flex sm:flex-row-reverse border-t border-gray-100">
          <button type="button" onclick="submitForm()" class="w-full inline-flex justify-center items-center rounded-lg border border-transparent shadow-md px-6 py-3 bg-red-600 text-base font-bold text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto transition-all transform hover:-translate-y-0.5">
            Yes, Confirm Withdrawal
          </button>
          <button type="button" onclick="closeModal()" class="mt-3 w-full inline-flex justify-center items-center rounded-lg border border-gray-300 shadow-sm px-6 py-3 bg-white text-base font-bold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto transition-all">
            Cancel
          </button>
        </div>
      </div>
    </div>
  </div>

  <div id="errorModal" class="hidden fixed inset-0 z-[60] overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-900 bg-opacity-70 transition-opacity backdrop-blur-sm"></div>
    <div class="flex items-center justify-center min-h-screen px-4 p-6">
      <div class="modal-animate relative bg-white rounded-2xl shadow-2xl transform transition-all w-full sm:max-w-sm flex flex-col overflow-hidden">
        <div class="bg-white p-6 flex flex-col items-center text-center">
            <div class="h-14 w-14 rounded-full bg-red-100 flex items-center justify-center mb-4">
              <i data-feather="x-circle" class="text-red-600 h-8 w-8"></i>
            </div>
            <h3 class="text-xl font-extrabold text-gray-800 mb-2">Attention Needed</h3>
            <p id="errorMessage" class="text-sm text-gray-600">Something went wrong.</p>
            <button type="button" onclick="closeErrorModal()" class="mt-6 w-full inline-flex justify-center items-center rounded-lg border border-transparent shadow-sm px-4 py-2.5 bg-gray-800 text-base font-bold text-white hover:bg-gray-900 focus:outline-none transition-all">
                Okay, I understand
            </button>
        </div>
      </div>
    </div>
  </div>

  <script>
    AOS.init();
    feather.replace();

    function toggleOtherReason() {
        const reason = document.getElementById('reason').value;
        const container = document.getElementById('otherReasonContainer');
        if (reason === 'Other') {
            container.classList.remove('hidden');
        } else {
            container.classList.add('hidden');
        }
    }

    function toggleRow(row) {
        const checkbox = row.querySelector('input[type="checkbox"]');
        const isChecked = checkbox.checked;

        if (isChecked) {
            checkbox.checked = false;
            row.classList.remove('bg-red-50', 'border-red-300');
            row.classList.add('bg-white', 'border-gray-300');
        } else {
            checkbox.checked = true;
            row.classList.remove('bg-white', 'border-gray-300');
            row.classList.add('bg-red-50', 'border-red-300');
        }
    }

    // --- ERROR MODAL FUNCTIONS ---
    function showError(msg) {
        document.getElementById('errorMessage').innerText = msg;
        document.getElementById('errorModal').classList.remove('hidden');
    }
    function closeErrorModal() {
        document.getElementById('errorModal').classList.add('hidden');
    }

    function showConfirmationModal() {
        // 1. Get all Checked boxes
        const checkboxes = document.querySelectorAll('input[name="enrollment_ids[]"]:checked');
        
        if (checkboxes.length === 0) {
            showError("Please select at least one subject from the table to withdraw.");
            return;
        }

        // 2. Check Reason
        const reasonSelect = document.getElementById('reason').value;
        const otherReason = document.getElementById('otherReason').value;
        
        if (reasonSelect === "") {
            showError("Please select a reason for withdrawal.");
            return;
        }
        if (reasonSelect === "Other" && otherReason.trim() === "") {
            showError("Please specify your reason in the text box provided.");
            return;
        }

        // 3. Check Agreement
        const agreement = document.getElementById('agreement');
        if (!agreement.checked) {
             showError("You must agree to the terms and conditions before submitting.");
             return;
        }

        // 4. Build the List for the Modal
        const listContainer = document.getElementById('modalSubjectList');
        listContainer.innerHTML = ''; 

        checkboxes.forEach(chk => {
            const row = chk.closest('tr');
            const code = row.querySelector('.course-code').innerText;
            const name = row.querySelector('.course-name').innerText;
            
            const li = document.createElement('li');
            li.className = "p-4 flex items-center justify-between hover:bg-gray-50 transition-colors";
            li.innerHTML = `
                <div class="flex items-center">
                    <div class="bg-red-100 p-2 rounded-md mr-3">
                        <i data-feather="book-open" class="text-red-600 h-4 w-4"></i>
                    </div>
                    <div>
                        <span class="block font-bold text-gray-900 text-sm">${code}</span>
                        <span class="block text-xs text-gray-500">${name}</span>
                    </div>
                </div>
            `;
            listContainer.appendChild(li);
        });
        feather.replace(); 

        // 5. Reason
        let finalReason = reasonSelect;
        if(reasonSelect === 'Other') finalReason = otherReason;
        
        const addInfo = document.getElementById('additionalInfo').value;
        if(addInfo.trim() !== "") {
            finalReason += " (" + addInfo + ")";
        }
        document.getElementById('modalReason').innerText = finalReason;

        // 6. Show Modal
        document.getElementById('confirmModal').classList.remove('hidden');
    }

    function closeModal() {
        document.getElementById('confirmModal').classList.add('hidden');
    }

    function submitForm() {
        document.getElementById('withdrawalForm').submit();
    }
  </script>
</body>
</html>