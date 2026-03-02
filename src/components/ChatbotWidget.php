<?php
// This file contains the HTML/CSS/JS for the chatbot widget
?>
<div id="chatbot-widget" class="fixed bottom-6 right-6 z-50">
    <!-- Chat Button -->
    <button id="chatbot-toggle" class="w-14 h-14 bg-blue-600 hover:bg-blue-700 text-white rounded-full shadow-lg flex items-center justify-center transition-all duration-300 hover:scale-110">
        <i class="fas fa-robot text-xl"></i>
    </button>

    <!-- Chat Window -->
    <!-- Chat Window - Extra Large -->
<div id="chatbot-window" class="hidden absolute bottom-16 right-0 w-[500px] h-[550px] bg-white rounded-lg shadow-xl border border-gray-200 flex flex-col">
        <!-- Header -->
        <div class="bg-blue-600 text-white p-4 rounded-t-lg flex justify-between items-center">
            <div>
                <h3 class="font-semibold">Campus Assistant</h3>
                <p class="text-blue-100 text-xs">Online • Ready to help</p>
            </div>
            <button id="chatbot-close" class="text-white hover:text-blue-200">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Messages Container -->
        <div id="chatbot-messages" class="flex-1 p-4 overflow-y-auto bg-gray-50">
            <div class="chat-message bot-message">
                <div class="message-bubble">
                    <div class="message-content">
                        Hello! I'm your campus assistant. 👋 I can help you with academic and campus information. Type <strong>'help'</strong> to see all available topics or ask me anything!
                    </div>
                    <div class="quick-replies mt-2 flex flex-wrap gap-2">
                        <button class="quick-reply-btn" data-payload="help">📋 Help Menu</button>
                        <button class="quick-reply-btn" data-payload="results">📊 My Results</button>
                        <button class="quick-reply-btn" data-payload="exams">📅 Exams</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Input Area -->
        <div class="p-4 border-t border-gray-200">
            <div class="flex space-x-2">
                <input 
                    type="text" 
                    id="chatbot-input" 
                    placeholder="Type 'help' for options..." 
                    class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                    maxlength="500"
                >
                <button id="chatbot-send" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.chat-message {
    margin-bottom: 1rem;
    display: flex;
}

.user-message {
    justify-content: flex-end;
}

.bot-message {
    justify-content: flex-start;
}

.message-bubble {
    max-width: 85%;
    padding: 0.75rem 1rem;
    border-radius: 1rem;
    position: relative;
}

.user-message .message-bubble {
    background: #3b82f6;
    color: white;
    border-bottom-right-radius: 0.25rem;
}

.bot-message .message-bubble {
    background: white;
    color: #374151;
    border: 1px solid #e5e7eb;
    border-bottom-left-radius: 0.25rem;
}

.quick-replies {
    margin-top: 0.5rem;
}

.quick-reply-btn {
    background: #f3f4f6;
    border: 1px solid #d1d5db;
    border-radius: 0.75rem;
    padding: 0.375rem 0.75rem;
    font-size: 0.75rem;
    color: #374151;
    cursor: pointer;
    transition: all 0.2s;
    margin: 0.125rem;
    white-space: nowrap;
}

.quick-reply-btn:hover {
    background: #3b82f6;
    color: white;
    border-color: #3b82f6;
    transform: translateY(-1px);
}

#chatbot-messages {
    scrollbar-width: thin;
    scrollbar-color: #cbd5e0 #f7fafc;
}

#chatbot-messages::-webkit-scrollbar {
    width: 6px;
}

#chatbot-messages::-webkit-scrollbar-track {
    background: #f7fafc;
}

#chatbot-messages::-webkit-scrollbar-thumb {
    background: #cbd5e0;
    border-radius: 3px;
}

#chatbot-messages::-webkit-scrollbar-thumb:hover {
    background: #a0aec0;
}

.typing-indicator {
    display: inline-flex;
    align-items: center;
}

.typing-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #9ca3af;
    margin: 0 2px;
    animation: typing 1.4s infinite ease-in-out;
}

.typing-dot:nth-child(1) { animation-delay: -0.32s; }
.typing-dot:nth-child(2) { animation-delay: -0.16s; }

@keyframes typing {
    0%, 80%, 100% { transform: scale(0.8); opacity: 0.5; }
    40% { transform: scale(1); opacity: 1; }
}

.message-content strong {
    font-weight: 600;
}
</style>

<script>
class Chatbot {
    constructor() {
        this.isOpen = false;
        this.isLoading = false;
        this.initializeEventListeners();
    }

    initializeEventListeners() {
        // Toggle chatbot
        document.getElementById('chatbot-toggle').addEventListener('click', () => this.toggle());
        document.getElementById('chatbot-close').addEventListener('click', () => this.close());

        // Send message on button click
        document.getElementById('chatbot-send').addEventListener('click', () => this.sendMessage());

        // Send message on Enter key
        document.getElementById('chatbot-input').addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !this.isLoading) {
                this.sendMessage();
            }
        });

        // Quick reply buttons
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('quick-reply-btn')) {
                const payload = e.target.getAttribute('data-payload');
                this.handleQuickReply(payload, e.target.textContent);
            }
        });
    }

    toggle() {
        this.isOpen = !this.isOpen;
        const window = document.getElementById('chatbot-window');
        const toggle = document.getElementById('chatbot-toggle');

        if (this.isOpen) {
            window.classList.remove('hidden');
            toggle.classList.add('bg-blue-700');
            document.getElementById('chatbot-input').focus();
        } else {
            window.classList.add('hidden');
            toggle.classList.remove('bg-blue-700');
        }
    }

    close() {
        this.isOpen = false;
        document.getElementById('chatbot-window').classList.add('hidden');
        document.getElementById('chatbot-toggle').classList.remove('bg-blue-700');
    }

    async sendMessage() {
        const input = document.getElementById('chatbot-input');
        const message = input.value.trim();

        if (!message || this.isLoading) return;

        this.addMessage(message, 'user');
        input.value = '';
        this.showTypingIndicator();

        // Simulate API delay
        setTimeout(() => {
            this.generateResponse(message);
            this.hideTypingIndicator();
        }, 800);
    }

    handleQuickReply(payload, text) {
        this.addMessage(text, 'user');
        this.showTypingIndicator();

        // Simulate processing delay
        setTimeout(() => {
            this.generateResponse(payload);
            this.hideTypingIndicator();
        }, 600);
    }

    generateResponse(message) {
        const responses = {
            'help': {
                message: "🆘 <strong>How Can I Help You?</strong>\n\nHere are all the topics I can assist you with. Click any button below:\n\n<strong>📚 Academic Information</strong>\n• Your results and grades\n• Exam schedules\n• Study materials\n• Performance statistics\n• Class rank\n\n<strong>🎓 Course & Curriculum</strong>\n• Available programs\n• Course details\n• Faculty information\n• Academic calendar\n\n<strong>🏫 Campus Facilities</strong>\n• Library services\n• Sports facilities\n• Hostel accommodation\n• Transportation\n• Student clubs\n\n<strong>💼 Career & Support</strong>\n• Career services\n• Placement information\n• Fee structure\n• Scholarships\n• Admission process\n\nClick any button below or type your question!",
                quick_replies: [
                    {title: '📊 My Results', payload: 'results'},
                    {title: '📅 Exam Schedule', payload: 'exams'},
                    {title: '📚 Study Materials', payload: 'materials'},
                    {title: '🎓 Courses', payload: 'courses'},
                    {title: '👨‍🏫 Faculty', payload: 'faculty'},
                    {title: '📖 Library', payload: 'library'},
                    {title: '🏠 Hostel', payload: 'hostel'},
                    {title: '🚌 Transport', payload: 'transport'},
                    {title: '🎭 Clubs', payload: 'clubs'},
                    {title: '💼 Career', payload: 'career'},
                    {title: '💰 Fees', payload: 'fees'},
                    {title: '🏢 Facilities', payload: 'facilities'}
                ]
            },
            'results': {
                message: "📊 <strong>Your Recent Results</strong>\n\n• <strong>Mathematics</strong>: 85/100 (85%) - Grade: A\n• <strong>Science</strong>: 78/100 (78%) - Grade: B+\n• <strong>English</strong>: 92/100 (92%) - Grade: A+\n\n<strong>Overall Performance</strong>: 85%\n🎉 Excellent work! You're doing great!",
                quick_replies: [
                    {title: '📅 Exams', payload: 'exams'},
                    {title: '📚 Materials', payload: 'materials'},
                    {title: '📈 Performance', payload: 'performance'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'exams': {
                message: "📅 <strong>Your Upcoming Exams</strong>\n\n📝 <strong>Final Mathematics Exam</strong>\n📚 Mathematics\n📅 Dec 15, 2024\n⏰ 9:00 AM - 12:00 PM\n🏠 Room: 301\n\n📝 <strong>Science Practical</strong>\n📚 Science\n📅 Dec 18, 2024\n⏰ 2:00 PM - 4:00 PM\n🏠 Room: Lab-2\n\nGood luck with your preparations! 💪",
                quick_replies: [
                    {title: '📚 Materials', payload: 'materials'},
                    {title: '📊 Results', payload: 'results'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'materials': {
                message: "📚 <strong>Available Study Materials</strong>\n\n📄 <strong>Math Chapter 5 Notes</strong>\n📖 Mathematics\n📦 2.4 MB\n\n📝 <strong>Science Lab Manual</strong>\n📖 Science\n📦 1.8 MB\n\n📊 <strong>English Grammar Guide</strong>\n📖 English\n📦 3.1 MB\n\nYou can download these from the 'Study Materials' section.",
                quick_replies: [
                    {title: '📅 Exams', payload: 'exams'},
                    {title: '📊 Results', payload: 'results'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'courses': {
                message: "📚 <strong>Course Information</strong>\n\n<strong>Available Programs:</strong>\n• Bachelor of Computer Science (4 years)\n• Bachelor of Business Administration (3 years)\n• Bachelor of Arts (3 years)\n• Master of Science (2 years)\n\n<strong>Core Subjects:</strong>\n• Programming & Data Structures\n• Database Management Systems\n• Computer Networks\n• Software Engineering\n\nVisit Academic Office for detailed curriculum.",
                quick_replies: [
                    {title: '👨‍🏫 Faculty', payload: 'faculty'},
                    {title: '📅 Calendar', payload: 'calendar'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'faculty': {
                message: "👨‍🏫 <strong>Faculty Information</strong>\n\n<strong>Computer Science:</strong>\n• Dr. Smith - Data Structures\n• Prof. Johnson - Database Systems\n• Dr. Williams - Web Development\n\n<strong>Mathematics:</strong>\n• Dr. Davis - Calculus\n• Prof. Miller - Statistics\n\n<strong>Office Hours:</strong> Mon-Fri: 10AM-4PM\nEmail: faculty@campus.edu",
                quick_replies: [
                    {title: '🎓 Courses', payload: 'courses'},
                    {title: '📞 Contact', payload: 'contact'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'library': {
                message: "📖 <strong>Library Services</strong>\n\n<strong>Hours:</strong>\nMon-Fri: 8AM-10PM\nSat: 9AM-6PM\nSun: 10AM-4PM\n\n<strong>Services:</strong>\n• Book Lending (2 weeks)\n• E-Book Access\n• Research Databases\n• Study Rooms\n• Computer Stations\n\n<strong>Contact:</strong> library@campus.edu",
                quick_replies: [
                    {title: '📚 Materials', payload: 'materials'},
                    {title: '💻 Computer Lab', payload: 'facilities'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'hostel': {
                message: "🏠 <strong>Hostel Accommodation</strong>\n\n<strong>Facilities:</strong>\n• Single/Double Rooms\n• Wi-Fi Connectivity\n• Study Rooms\n• Laundry Facilities\n• 24/7 Security\n• Mess/Cafeteria\n\n<strong>Fees:</strong>\n• Single Room: $1,200/semester\n• Double Room: $800/semester\n• Mess Charges: $600/semester",
                quick_replies: [
                    {title: '🏢 Facilities', payload: 'facilities'},
                    {title: '🚌 Transport', payload: 'transport'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'transport': {
                message: "🚌 <strong>Campus Transportation</strong>\n\n<strong>College Bus Service:</strong>\n• Routes covering all major areas\n• Frequency: Every 30 minutes\n• First Bus: 7:00 AM\n• Last Bus: 8:00 PM\n\n<strong>Fee:</strong> $150/semester\n\n<strong>Public Transport Nearby:</strong>\n• Metro Station: 1km from campus\n• Bus Stop: 500m from main gate",
                quick_replies: [
                    {title: '🏠 Hostel', payload: 'hostel'},
                    {title: '🏢 Facilities', payload: 'facilities'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'clubs': {
                message: "🎭 <strong>Student Clubs & Activities</strong>\n\n<strong>Technical Clubs:</strong>\n• Coding Club - Weekly workshops\n• Robotics Club - Build projects\n• AI Club - ML discussions\n\n<strong>Cultural Clubs:</strong>\n• Music Club\n• Drama Club\n• Art Club\n\n<strong>Sports Clubs:</strong>\n• Basketball, Soccer, Cricket\n• Badminton & Table Tennis\n\nVisit Student Activity Center to join!",
                quick_replies: [
                    {title: '🎉 Events', payload: 'events'},
                    {title: '⚽ Sports', payload: 'facilities'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'career': {
                message: "💼 <strong>Career Services</strong>\n\n<strong>Services:</strong>\n• Resume Building\n• Mock Interviews\n• Career Counseling\n• Internship Placement\n• Job Fairs\n\n<strong>Top Recruiters:</strong>\nGoogle, Microsoft, Amazon\nGoldman Sachs, Deloitte\n\n<strong>Placement Stats:</strong>\n• Average Package: $75,000\n• Placement Rate: 92%\n\nVisit Career Center for appointments.",
                quick_replies: [
                    {title: '🎓 Courses', payload: 'courses'},
                    {title: '📞 Contact', payload: 'contact'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'fees': {
                message: "💰 <strong>Fee Structure 2024</strong>\n\n<strong>Tuition per Semester:</strong>\n• Undergraduate: $5,000\n• Postgraduate: $6,500\n\n<strong>Additional Fees:</strong>\n• Registration: $200\n• Library: $100\n• Sports: $50\n• Laboratory: $150\n\n<strong>Payment Options:</strong>\n• Online Portal\n• Bank Transfer\n• Installment Plans",
                quick_replies: [
                    {title: '🎯 Scholarships', payload: 'scholarship'},
                    {title: '📞 Contact', payload: 'contact'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'facilities': {
                message: "🏢 <strong>Campus Facilities</strong>\n\n<strong>Academic:</strong>\n• Smart Classrooms\n• Computer Labs (24/7)\n• Science Laboratories\n• Auditorium\n\n<strong>Sports:</strong>\n• Gymnasium\n• Basketball Court\n• Soccer Field\n• Swimming Pool\n• Tennis Courts\n\n<strong>Other:</strong>\n• Medical Center\n• Counseling Services\n• Food Court\n• Bank ATM",
                quick_replies: [
                    {title: '📖 Library', payload: 'library'},
                    {title: '🏠 Hostel', payload: 'hostel'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'performance': {
                message: "📈 <strong>Your Academic Performance</strong>\n\n• <strong>Overall Percentage</strong>: 85%\n• <strong>Class Rank</strong>: 3\n• <strong>Subjects Enrolled</strong>: 5\n• <strong>Exams Passed</strong>: 12\n\n🎉 <strong>Outstanding!</strong> You're among the top performers!",
                quick_replies: [
                    {title: '📊 Results', payload: 'results'},
                    {title: '📚 Materials', payload: 'materials'},
                    {title: '📋 Help', payload: 'help'}
                ]
            },
            'contact': {
                message: "📞 <strong>Contact Information</strong>\n\n• 📞 Main Office: +1 (555) 123-4567\n• 📧 Email: info@campus.edu\n• 🆘 Student Support: support@campus.edu\n• 🚨 Emergency: +1 (555) 911-9111\n• 📍 Address: 123 Campus Drive, Education City\n\n<strong>Office Hours:</strong> Monday-Friday, 9:00 AM - 5:00 PM",
                quick_replies: [
                    {title: '📋 Help', payload: 'help'},
                    {title: '🏢 Facilities', payload: 'facilities'}
                ]
            }
        };

        // Default response for irrelevant messages
        const defaultResponse = {
            message: "🤔 I didn't understand that. I'm here to help you with academic and campus information.\n\nPlease type <strong>'help'</strong> to see all the topics I can assist you with, or ask me about:\n\n• Your academic results 📊\n• Upcoming exams 📅\n• Study materials 📚\n• Campus facilities 🏫\n• Course information 🎓",
            quick_replies: [
                {title: '📋 Get Help Menu', payload: 'help'},
                {title: '📊 My Results', payload: 'results'},
                {title: '🏫 Campus Info', payload: 'campus'}
            ]
        };

        // Check for irrelevant messages
        const irrelevantPatterns = [
            'asd', 'fgh', 'jkl', 'qwe', 'rty', 'uio', 'zxc', 'vbn', 'm',
            'test', 'testing', 'demo'
        ];

        const isIrrelevant = irrelevantPatterns.some(pattern => 
            message.toLowerCase() === pattern || message.length <= 2
        );

        const response = isIrrelevant ? defaultResponse : 
                        responses[message.toLowerCase()] || defaultResponse;
        
        this.addBotResponse(response);
    }

    addMessage(message, type) {
        const messagesContainer = document.getElementById('chatbot-messages');
        
        const messageDiv = document.createElement('div');
        messageDiv.className = `chat-message ${type}-message`;
        
        const bubbleDiv = document.createElement('div');
        bubbleDiv.className = 'message-bubble';
        
        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';
        contentDiv.textContent = message;
        
        bubbleDiv.appendChild(contentDiv);
        messageDiv.appendChild(bubbleDiv);
        messagesContainer.appendChild(messageDiv);
        
        this.scrollToBottom();
    }

    addBotResponse(response) {
        const messagesContainer = document.getElementById('chatbot-messages');
        
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chat-message bot-message';
        
        const bubbleDiv = document.createElement('div');
        bubbleDiv.className = 'message-bubble';
        
        const contentDiv = document.createElement('div');
        contentDiv.className = 'message-content';
        contentDiv.innerHTML = response.message.replace(/\n/g, '<br>');
        
        bubbleDiv.appendChild(contentDiv);
        
        // Add quick replies if available
        if (response.quick_replies && response.quick_replies.length > 0) {
            const quickRepliesDiv = document.createElement('div');
            quickRepliesDiv.className = 'quick-replies mt-2 flex flex-wrap gap-2';
            
            response.quick_replies.forEach(reply => {
                const button = document.createElement('button');
                button.className = 'quick-reply-btn';
                button.setAttribute('data-payload', reply.payload);
                button.textContent = reply.title;
                quickRepliesDiv.appendChild(button);
            });
            
            bubbleDiv.appendChild(quickRepliesDiv);
        }
        
        messageDiv.appendChild(bubbleDiv);
        messagesContainer.appendChild(messageDiv);
        
        this.scrollToBottom();
    }

    showTypingIndicator() {
        this.isLoading = true;
        const messagesContainer = document.getElementById('chatbot-messages');
        
        const messageDiv = document.createElement('div');
        messageDiv.className = 'chat-message bot-message';
        messageDiv.id = 'typing-indicator';
        
        const bubbleDiv = document.createElement('div');
        bubbleDiv.className = 'message-bubble';
        
        const typingDiv = document.createElement('div');
        typingDiv.className = 'typing-indicator';
        typingDiv.innerHTML = `
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
            <div class="typing-dot"></div>
        `;
        
        bubbleDiv.appendChild(typingDiv);
        messageDiv.appendChild(bubbleDiv);
        messagesContainer.appendChild(messageDiv);
        
        this.scrollToBottom();
    }

    hideTypingIndicator() {
        this.isLoading = false;
        const typingIndicator = document.getElementById('typing-indicator');
        if (typingIndicator) {
            typingIndicator.remove();
        }
    }

    scrollToBottom() {
        const messagesContainer = document.getElementById('chatbot-messages');
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }
}

// Initialize chatbot when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new Chatbot();
});
</script>