<?php
class ChatbotService {
    private $studentService;
    private $examService;
    private $materialService;

    public function __construct($db) {
        $this->studentService = new StudentService($db);
        $this->examService = new ExamService($db);
        $this->materialService = new MaterialService($db);
    }

    public function getResponse($studentId, $message) {
        // Get student data
        $student = $this->studentService->getStudentByUserId($studentId);
        $studentStats = $this->studentService->getStudentStatistics($student['id']);
        $upcomingExams = $this->studentService->getUpcomingExams($student['id']);
        $recentResults = $this->studentService->getRecentResults($student['id']);
        $studentMaterials = $this->materialService->getStudentMaterials($student['id']);

        // Convert to lowercase for matching
        $message = strtolower(trim($message));

        // Check for irrelevant messages
        if ($this->isIrrelevant($message)) {
            return $this->getIrrelevantResponse();
        }

        // Regex-response pairs
        $responses = [
            // Greetings
            '/^(hi|hello|hey|hola|namaste|good morning|good afternoon|good evening)$/' => 
                $this->getGreetingResponse($student),

            // Results and grades
            '/(result|grade|mark|score|percentage|gpa)/' => 
                $this->getResultsResponse($studentStats, $recentResults),

            // Exams
            '/(exam|test|schedule|upcoming|when is|date)/' => 
                $this->getExamsResponse($upcomingExams),

            // Study materials
            '/(material|study|book|pdf|document|resource|notes)/' => 
                $this->getMaterialsResponse($studentMaterials),

            // Performance
            '/(performance|average|how am i doing|progress)/' => 
                $this->getPerformanceResponse($studentStats),

            // Rank
            '/(rank|position|standing|class position)/' => 
                $this->getRankResponse($studentStats),

            // Courses and curriculum
            '/(course|curriculum|syllabus|what courses|my courses|subjects offered)/' => 
                $this->getCoursesResponse($student),

            // Semester information
            '/(semester|term|academic calendar|when does|holiday|break|vacation)/' => 
                $this->getSemesterResponse(),

            // Faculty and teachers
            '/(teacher|faculty|professor|instructor|who teaches|staff)/' => 
                $this->getFacultyResponse(),

            // Fees and payments
            '/(fee|payment|tuition|cost|how much|financial)/' => 
                $this->getFeesResponse(),

            // Library services
            '/(library|book|borrow|loan|research|study space)/' => 
                $this->getLibraryResponse(),

            // Hostel and accommodation
            '/(hostel|accommodation|room|stay|living|residence)/' => 
                $this->getHostelResponse(),

            // Transportation
            '/(transport|bus|commute|travel|how to reach)/' => 
                $this->getTransportResponse(),

            // Clubs and activities
            '/(club|activity|extracurricular|sports|cultural|event)/' => 
                $this->getClubsResponse(),

            // Career services
            '/(career|placement|job|internship|interview|resume)/' => 
                $this->getCareerResponse(),

            // Academic calendar
            '/(calendar|schedule|important dates|deadline)/' => 
                $this->getAcademicCalendarResponse(),

            // Campus facilities
            '/(facility|lab|laboratory|computer|sports|gym|auditorium)/' => 
                $this->getFacilitiesResponse(),

            // Admission queries
            '/(admission|apply|enroll|eligibility|requirement)/' => 
                $this->getAdmissionResponse(),

            // Scholarship
            '/(scholarship|financial aid|grant|funding)/' => 
                $this->getScholarshipResponse(),

            // Help
            '/(help|support|what can you do|how to use|options|menu)/' => 
                $this->getHelpResponse(),

            // Default fallback
            '/.*/' => $this->getIrrelevantResponse()
        ];

        // Find matching response
        foreach ($responses as $pattern => $response) {
            if (preg_match($pattern, $message)) {
                return $response;
            }
        }

        return $this->getIrrelevantResponse();
    }

    private function isIrrelevant($message) {
        $irrelevantPatterns = [
            '/^(asd|fgh|jkl|qwe|rty|uio|zxc|vbn|m)$/',
            '/^[a-z]{1,3}$/',
            '/^(test|testing|demo)$/',
            '/^[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?]+$/'
        ];

        foreach ($irrelevantPatterns as $pattern) {
            if (preg_match($pattern, $message)) {
                return true;
            }
        }

        return false;
    }

    private function getIrrelevantResponse() {
        $response = "🤔 I didn't understand that. I'm here to help you with academic and campus information.\n\n";
        $response .= "Please type **'help'** to see all the topics I can assist you with, or ask me about:\n\n";
        $response .= "• Your academic results 📊\n";
        $response .= "• Upcoming exams 📅\n";
        $response .= "• Study materials 📚\n";
        $response .= "• Campus facilities 🏫\n";
        $response .= "• Course information 🎓";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => 'Get Help Menu', 'payload' => 'help'],
                ['title' => 'My Results', 'payload' => 'results'],
                ['title' => 'Campus Info', 'payload' => 'campus']
            ]
        ];
    }

    private function getGreetingResponse($student) {
        $name = $student['first_name'] ?? 'Student';
        $time = date('H');
        $greeting = ($time < 12) ? 'Good morning' : (($time < 17) ? 'Good afternoon' : 'Good evening');
        
        $response = "{$greeting}, {$name}! 👋 I'm your campus assistant.\n\n";
        $response .= "I can help you with academic and campus information. Type **'help'** to see all available topics or ask me anything!";
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📋 Help Menu', 'payload' => 'help'],
                ['title' => '📊 My Results', 'payload' => 'results'],
                ['title' => '📅 Exams', 'payload' => 'exams'],
                ['title' => '📚 Materials', 'payload' => 'materials']
            ]
        ];
    }

    private function getHelpResponse() {
        $response = "🆘 **How Can I Help You?**\n\n";
        $response .= "Here are all the topics I can assist you with. Click any button below:\n\n";
        
        $response .= "**📚 Academic Information**\n";
        $response .= "• Your results and grades\n";
        $response .= "• Exam schedules\n";
        $response .= "• Study materials\n";
        $response .= "• Performance statistics\n";
        $response .= "• Class rank\n\n";
        
        $response .= "**🎓 Course & Curriculum**\n";
        $response .= "• Available programs\n";
        $response .= "• Course details\n";
        $response .= "• Faculty information\n";
        $response .= "• Academic calendar\n\n";
        
        $response .= "**🏫 Campus Facilities**\n";
        $response .= "• Library services\n";
        $response .= "• Sports facilities\n";
        $response .= "• Hostel accommodation\n";
        $response .= "• Transportation\n";
        $response .= "• Student clubs\n\n";
        
        $response .= "**💼 Career & Support**\n";
        $response .= "• Career services\n";
        $response .= "• Placement information\n";
        $response .= "• Fee structure\n";
        $response .= "• Scholarships\n";
        $response .= "• Admission process\n\n";
        
        $response .= "Click any button below or type your question!";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📊 My Results', 'payload' => 'results'],
                ['title' => '📅 Exam Schedule', 'payload' => 'exams'],
                ['title' => '📚 Study Materials', 'payload' => 'materials'],
                ['title' => '🎓 Courses', 'payload' => 'courses'],
                ['title' => '👨‍🏫 Faculty', 'payload' => 'faculty'],
                ['title' => '📖 Library', 'payload' => 'library'],
                ['title' => '🏠 Hostel', 'payload' => 'hostel'],
                ['title' => '🚌 Transport', 'payload' => 'transport'],
                ['title' => '🎭 Clubs', 'payload' => 'clubs'],
                ['title' => '💼 Career', 'payload' => 'career'],
                ['title' => '💰 Fees', 'payload' => 'fees'],
                ['title' => '🏢 Facilities', 'payload' => 'facilities']
            ]
        ];
    }

    private function getResultsResponse($studentStats, $recentResults) {
        if (empty($recentResults)) {
            $response = "📊 **Your Academic Results**\n\n";
            $response .= "No results available yet. Check back after your exams! 📝";
        } else {
            $response = "📊 **Your Recent Results**\n\n";
            foreach (array_slice($recentResults, 0, 3) as $result) {
                $response .= "• **{$result['subject_name']}**: {$result['marks_obtained']}/{$result['max_marks']} ({$result['percentage']}%) - Grade: {$result['grade']}\n";
            }
            $response .= "\n**Overall Performance**: {$studentStats['overall_percentage']}%";
            
            if ($studentStats['overall_percentage'] >= 80) {
                $response .= "\n🎉 Excellent work! You're doing great!";
            } elseif ($studentStats['overall_percentage'] >= 60) {
                $response .= "\n👍 Good job! Keep improving!";
            }
        }
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📅 Exams', 'payload' => 'exams'],
                ['title' => '📚 Materials', 'payload' => 'materials'],
                ['title' => '📈 Performance', 'payload' => 'performance'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getExamsResponse($upcomingExams) {
        if (empty($upcomingExams)) {
            $response = "📅 **Upcoming Exams**\n\nNo upcoming exams scheduled. Enjoy your study time! 📚";
        } else {
            $response = "📅 **Your Upcoming Exams**\n\n";
            foreach ($upcomingExams as $exam) {
                $date = date('M j, Y', strtotime($exam['exam_date']));
                $response .= "📝 **{$exam['exam_name']}**\n";
                $response .= "   📚 {$exam['subject_name']}\n";
                $response .= "   📅 {$date}\n";
                $response .= "   ⏰ {$exam['start_time']} - {$exam['end_time']}\n";
                if ($exam['room_number']) {
                    $response .= "   🏠 Room: {$exam['room_number']}\n";
                }
                $response .= "\n";
            }
            $response .= "Good luck with your preparations! 💪";
        }
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📚 Materials', 'payload' => 'materials'],
                ['title' => '📊 Results', 'payload' => 'results'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getMaterialsResponse($studentMaterials) {
        if (empty($studentMaterials)) {
            $response = "📚 **Study Materials**\n\nNo study materials available at the moment. Check with your teachers for resources.";
        } else {
            $response = "📚 **Available Study Materials**\n\n";
            foreach (array_slice($studentMaterials, 0, 5) as $material) {
                $icon = $this->getFileIcon($material['file_type']);
                $response .= "{$icon} **{$material['title']}**\n";
                $response .= "   📖 {$material['subject_name']}\n";
                $response .= "   📦 " . $this->materialService->formatFileSize($material['file_size']) . "\n\n";
            }
            $response .= "You can download these from the 'Study Materials' section.";
        }
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📅 Exams', 'payload' => 'exams'],
                ['title' => '📊 Results', 'payload' => 'results'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getFileIcon($fileType) {
        $icons = [
            'pdf' => '📄',
            'doc' => '📝',
            'docx' => '📝',
            'ppt' => '📊',
            'pptx' => '📊',
            'xls' => '📈',
            'xlsx' => '📈',
            'zip' => '📦',
            'default' => '📁'
        ];
        
        return $icons[strtolower($fileType)] ?? $icons['default'];
    }

    private function getPerformanceResponse($studentStats) {
        $response = "📈 **Your Academic Performance**\n\n";
        $response .= "• **Overall Percentage**: {$studentStats['overall_percentage']}%\n";
        $response .= "• **Class Rank**: {$studentStats['class_rank']}\n";
        $response .= "• **Subjects Enrolled**: {$studentStats['total_subjects']}\n";
        $response .= "• **Exams Passed**: {$studentStats['passed_exams']}\n\n";
        
        if ($studentStats['overall_percentage'] >= 80) {
            $response .= "🎉 **Outstanding!** You're among the top performers!";
        } elseif ($studentStats['overall_percentage'] >= 60) {
            $response .= "👍 **Good work!** You're doing well. Keep it up!";
        } else {
            $response .= "💪 **Keep going!** Focus on consistent study habits.";
        }
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📊 Results', 'payload' => 'results'],
                ['title' => '📚 Materials', 'payload' => 'materials'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getRankResponse($studentStats) {
        $response = "🏆 **Your Class Rank**\n\n";
        $response .= "You are currently ranked **{$studentStats['class_rank']}** in your class.\n\n";
        
        if ($studentStats['class_rank'] == 1) {
            $response .= "🥇 **Congratulations!** You're ranked #1! Amazing work!";
        } elseif ($studentStats['class_rank'] <= 5) {
            $response .= "🎯 **Excellent!** You're among the top 5 students!";
        } elseif ($studentStats['class_rank'] <= 10) {
            $response .= "⭐ **Great job!** You're in the top 10!";
        } else {
            $response .= "💪 **Keep working hard!** Every improvement counts!";
        }
        
        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📊 Results', 'payload' => 'results'],
                ['title' => '📈 Performance', 'payload' => 'performance'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getCoursesResponse($student) {
        $response = "📚 **Course Information**\n\n";
        $response .= "**Available Programs:**\n";
        $response .= "• Bachelor of Computer Science (4 years)\n";
        $response .= "• Bachelor of Business Administration (3 years)\n";
        $response .= "• Bachelor of Arts (3 years)\n";
        $response .= "• Master of Science (2 years)\n\n";
        
        $response .= "**Core Subjects Include:**\n";
        $response .= "• Programming & Data Structures\n";
        $response .= "• Database Management Systems\n";
        $response .= "• Computer Networks\n";
        $response .= "• Software Engineering\n";
        $response .= "• Web Technologies\n\n";
        
        $response .= "Visit the Academic Office for detailed curriculum.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '👨‍🏫 Faculty', 'payload' => 'faculty'],
                ['title' => '📅 Calendar', 'payload' => 'calendar'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getSemesterResponse() {
        $response = "📅 **Academic Calendar 2024**\n\n";
        $response .= "**Spring Semester:**\n";
        $response .= "• Classes Start: January 15\n";
        $response .= "• Mid Terms: March 1-8\n";
        $response .= "• Spring Break: March 15-22\n";
        $response .= "• Final Exams: May 1-10\n\n";
        
        $response .= "**Fall Semester:**\n";
        $response .= "• Classes Start: August 20\n";
        $response .= "• Mid Terms: October 5-12\n";
        $response .= "• Thanksgiving Break: November 25-29\n";
        $response .= "• Final Exams: December 15-22\n\n";
        
        $response .= "Check notice board for updates.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📅 Exams', 'payload' => 'exams'],
                ['title' => '📖 Library', 'payload' => 'library'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getFacultyResponse() {
        $response = "👨‍🏫 **Faculty Information**\n\n";
        $response .= "**Computer Science Department:**\n";
        $response .= "• Dr. Smith - Data Structures\n";
        $response .= "• Prof. Johnson - Database Systems\n";
        $response .= "• Dr. Williams - Web Development\n";
        $response .= "• Prof. Brown - Algorithms\n\n";
        
        $response .= "**Mathematics Department:**\n";
        $response .= "• Dr. Davis - Calculus\n";
        $response .= "• Prof. Miller - Statistics\n\n";
        
        $response .= "**Office Hours:**\n";
        $response .= "Monday-Friday: 10:00 AM - 4:00 PM\n";
        $response .= "Email: faculty@campus.edu\n\n";
        
        $response .= "Faculty offices are located in the Academic Building, 2nd Floor.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🎓 Courses', 'payload' => 'courses'],
                ['title' => '📞 Contact', 'payload' => 'contact'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getFeesResponse() {
        $response = "💰 **Fee Structure 2024**\n\n";
        $response .= "**Tuition Fees per Semester:**\n";
        $response .= "• Undergraduate: $5,000\n";
        $response .= "• Postgraduate: $6,500\n\n";
        
        $response .= "**Additional Fees:**\n";
        $response .= "• Registration Fee: $200\n";
        $response .= "• Library Fee: $100\n";
        $response .= "• Sports Fee: $50\n";
        $response .= "• Laboratory Fee: $150 (if applicable)\n\n";
        
        $response .= "**Payment Options:**\n";
        $response .= "• Online Payment Portal\n";
        $response .= "• Bank Transfer\n";
        $response .= "• Installment Plans Available\n\n";
        
        $response .= "Contact Accounts Office for payment issues.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🎯 Scholarships', 'payload' => 'scholarship'],
                ['title' => '📞 Contact', 'payload' => 'contact'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getLibraryResponse() {
        $response = "📖 **Library Services**\n\n";
        $response .= "**Hours of Operation:**\n";
        $response .= "• Monday-Friday: 8:00 AM - 10:00 PM\n";
        $response .= "• Saturday: 9:00 AM - 6:00 PM\n";
        $response .= "• Sunday: 10:00 AM - 4:00 PM\n\n";
        
        $response .= "**Services Available:**\n";
        $response .= "• Book Lending (2 weeks)\n";
        $response .= "• E-Book Access\n";
        $response .= "• Research Databases\n";
        $response .= "• Study Rooms (book in advance)\n";
        $response .= "• Computer Stations\n";
        $response .= "• Printing & Photocopying\n\n";
        
        $response .= "**Contact:**\n";
        $response .= "• Phone: Ext. 1234\n";
        $response .= "• Email: library@campus.edu\n";
        $response .= "• Librarian: Ms. Wilson";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📚 Materials', 'payload' => 'materials'],
                ['title' => '💻 Computer Lab', 'payload' => 'facilities'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getHostelResponse() {
        $response = "🏠 **Hostel Accommodation**\n\n";
        $response .= "**Hostel Facilities:**\n";
        $response .= "• Single/Double Occupancy Rooms\n";
        $response .= "• Wi-Fi Connectivity\n";
        $response .= "• Common Study Rooms\n";
        $response .= "• Laundry Facilities\n";
        $response .= "• 24/7 Security\n";
        $response .= "• Mess/Cafeteria\n\n";
        
        $response .= "**Fee Structure:**\n";
        $response .= "• Single Room: $1,200/semester\n";
        $response .= "• Double Room: $800/semester\n";
        $response .= "• Mess Charges: $600/semester\n\n";
        
        $response .= "**Application Process:**\n";
        $response .= "Apply through Student Portal\n";
        $response .= "Deadline: 2 weeks before semester start\n\n";
        
        $response .= "Contact Hostel Warden for queries.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🏢 Facilities', 'payload' => 'facilities'],
                ['title' => '🚌 Transport', 'payload' => 'transport'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getTransportResponse() {
        $response = "🚌 **Campus Transportation**\n\n";
        $response .= "**College Bus Service:**\n";
        $response .= "• Routes covering all major areas\n";
        $response .= "• Frequency: Every 30 minutes\n";
        $response .= "• First Bus: 7:00 AM\n";
        $response .= "• Last Bus: 8:00 PM\n\n";
        
        $response .= "**Fee:** $150/semester\n\n";
        
        $response .= "**Public Transport Nearby:**\n";
        $response .= "• Metro Station: 1km from campus\n";
        $response .= "• Bus Stop: 500m from main gate\n";
        $response .= "• Taxi/Uber pickup zone at gate\n\n";
        
        $response .= "**Parking Facilities:**\n";
        $response .= "• Student Parking: $50/semester\n";
        $response .= "• Bicycle stands available";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🏠 Hostel', 'payload' => 'hostel'],
                ['title' => '🏢 Facilities', 'payload' => 'facilities'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getClubsResponse() {
        $response = "🎭 **Student Clubs & Activities**\n\n";
        $response .= "**Technical Clubs:**\n";
        $response .= "• Coding Club - Weekly workshops\n";
        $response .= "• Robotics Club - Build projects\n";
        $response .= "• AI Club - ML discussions\n\n";
        
        $response .= "**Cultural Clubs:**\n";
        $response .= "• Music Club - Practice rooms available\n";
        $response .= "• Drama Club - Annual play production\n";
        $response .= "• Art Club - Exhibitions and workshops\n\n";
        
        $response .= "**Sports Clubs:**\n";
        $response .= "• Basketball Team\n";
        $response .= "• Soccer Club\n";
        $response .= "• Cricket Team\n";
        $response .= "• Badminton & Table Tennis\n\n";
        
        $response .= "**How to Join:**\n";
        $response .= "Visit Student Activity Center\n";
        $response .= "Club Fair: First month of each semester";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🎉 Events', 'payload' => 'events'],
                ['title' => '⚽ Sports', 'payload' => 'facilities'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getCareerResponse() {
        $response = "💼 **Career Services**\n\n";
        $response .= "**Services Offered:**\n";
        $response .= "• Resume Building Workshops\n";
        $response .= "• Mock Interviews\n";
        $response .= "• Career Counseling\n";
        $response .= "• Internship Placement\n";
        $response .= "• Job Fairs (Bi-annual)\n\n";
        
        $response .= "**Top Recruiters:**\n";
        $response .= "• Tech Companies: Google, Microsoft, Amazon\n";
        $response .= "• Finance: Goldman Sachs, Morgan Stanley\n";
        $response .= "• Consulting: Deloitte, PwC, EY\n\n";
        
        $response .= "**Placement Statistics:**\n";
        $response .= "• Average Package: $75,000\n";
        $response .= "• Highest Package: $120,000\n";
        $response .= "• Placement Rate: 92%\n\n";
        
        $response .= "Visit Career Center for appointments.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🎓 Courses', 'payload' => 'courses'],
                ['title' => '📞 Contact', 'payload' => 'contact'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getAcademicCalendarResponse() {
        $response = "📋 **Important Academic Dates**\n\n";
        $response .= "**Spring 2024:**\n";
        $response .= "• Jan 15: Classes Begin\n";
        $response .= "• Mar 1-8: Mid-term Exams\n";
        $response .= "• Apr 15: Project Submissions\n";
        $response .= "• May 1-10: Final Exams\n";
        $response .= "• May 20: Results Declaration\n\n";
        
        $response .= "**Fall 2024:**\n";
        $response .= "• Aug 20: Classes Begin\n";
        $response .= "• Oct 5-12: Mid-term Exams\n";
        $response .= "• Nov 20: Project Submissions\n";
        $response .= "• Dec 15-22: Final Exams\n";
        $response .= "• Jan 5: Results Declaration\n\n";
        
        $response .= "Check notice board for updates.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📅 Exams', 'payload' => 'exams'],
                ['title' => '📅 Holidays', 'payload' => 'holidays'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getFacilitiesResponse() {
        $response = "🏢 **Campus Facilities**\n\n";
        $response .= "**Academic Facilities:**\n";
        $response .= "• Smart Classrooms\n";
        $response .= "• Computer Labs (24/7 access)\n";
        $response .= "• Science Laboratories\n";
        $response .= "• Auditorium (500 capacity)\n\n";
        
        $response .= "**Sports Facilities:**\n";
        $response .= "• Gymnasium\n";
        $response .= "• Basketball Court\n";
        $response .= "• Soccer Field\n";
        $response .= "• Swimming Pool\n";
        $response .= "• Tennis Courts\n\n";
        
        $response .= "**Other Facilities:**\n";
        $response .= "• Medical Center\n";
        $response .= "• Counseling Services\n";
        $response .= "• Food Court\n";
        $response .= "• Bank ATM\n";
        $response .= "• Bookstore";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '📖 Library', 'payload' => 'library'],
                ['title' => '🏠 Hostel', 'payload' => 'hostel'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getAdmissionResponse() {
        $response = "🎓 **Admission Process**\n\n";
        $response .= "**Eligibility:**\n";
        $response .= "• Minimum 75% in 12th grade\n";
        $response .= "• Entrance Test Score\n";
        $response .= "• Personal Interview\n\n";
        
        $response .= "**Application Deadlines:**\n";
        $response .= "• Fall Intake: May 31\n";
        $response .= "• Spring Intake: November 30\n\n";
        
        $response .= "**Required Documents:**\n";
        $response .= "• Academic Transcripts\n";
        $response .= "• ID Proof\n";
        $response .= "• Passport Photos\n";
        $response .= "• Entrance Test Scorecard\n\n";
        
        $response .= "Apply online at: admissions.campus.edu";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '🎯 Scholarships', 'payload' => 'scholarship'],
                ['title' => '💰 Fees', 'payload' => 'fees'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }

    private function getScholarshipResponse() {
        $response = "🎯 **Scholarship Programs**\n\n";
        $response .= "**Merit-based Scholarships:**\n";
        $response .= "• Excellence Scholarship: 100% tuition\n";
        $response .= "• Merit Scholarship: 50% tuition\n";
        $response .= "• Achievement Scholarship: 25% tuition\n\n";
        
        $response .= "**Need-based Scholarships:**\n";
        $response .= "• Financial Aid Program\n";
        $response .= "• Sports Scholarships\n";
        $response .= "• Cultural Talent Scholarships\n\n";
        
        $response .= "**Eligibility:**\n";
        $response .= "• Maintain 3.0 GPA\n";
        $response .= "• Good attendance record\n";
        $response .= "• No disciplinary issues\n\n";
        
        $response .= "Apply through Financial Aid Office.";

        return [
            'message' => $response,
            'quick_replies' => [
                ['title' => '💰 Fees', 'payload' => 'fees'],
                ['title' => '🎓 Admission', 'payload' => 'admission'],
                ['title' => '📋 Help', 'payload' => 'help']
            ]
        ];
    }
}
?>