<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NexusMarks - Student Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        :root {
            --primary: #2563eb;      /* Calming blue */
            --secondary: #0ea5e9;    /* Lighter blue */
            --accent: #10b981;       /* Success green */
            --neutral: #475569;      /* Professional gray */
            --light: #f8fafc;        /* Light background */
            --dark: #1e293b;         /* Dark text */
        }
        
        body {
            background: linear-gradient(135deg, #e0f2fe, #f0f9ff);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        .knowledge-graph {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: -1;
            opacity: 0.6;
        }
        
        .node {
            position: absolute;
            width: 8px;
            height: 8px;
            background: var(--accent);
            border-radius: 50%;
            box-shadow: 0 0 10px var(--accent);
            animation: pulse 3s infinite;
        }
        
        .connection {
            position: absolute;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--secondary), transparent);
            transform-origin: left center;
        }
        
        .floating-element {
            position: absolute;
            font-size: 2rem;
            color: rgba(37, 99, 235, 0.1);
            animation: floatAround 20s linear infinite;
        }
        
        @keyframes floatAround {
            0% {
                transform: translate(0, 0) rotate(0deg);
            }
            25% {
                transform: translate(100px, 50px) rotate(90deg);
            }
            50% {
                transform: translate(50px, 100px) rotate(180deg);
            }
            75% {
                transform: translate(-50px, 75px) rotate(270deg);
            }
            100% {
                transform: translate(0, 0) rotate(360deg);
            }
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
                opacity: 0.7;
            }
            50% {
                transform: scale(1.5);
                opacity: 1;
            }
        }
        
        .main-container {
            backdrop-filter: blur(10px);
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid rgba(255, 255, 255, 0.8);
            box-shadow: 0 20px 40px -12px rgba(37, 99, 235, 0.15);
        }
        
        .role-card {
            background: white;
            border: 1px solid #e2e8f0;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            overflow: hidden;
            position: relative;
        }
        
        .role-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(37, 99, 235, 0.05), transparent);
            transition: left 0.7s;
        }
        
        .role-card:hover::before {
            left: 100%;
        }
        
        .role-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: 0 15px 30px -5px rgba(37, 99, 235, 0.15);
        }
        
        .icon-container {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2);
            transition: all 0.3s ease;
        }
        
        .role-card:hover .icon-container {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.3);
        }
        
        .title-animation {
            background: linear-gradient(90deg, var(--dark), var(--primary), var(--dark));
            background-size: 200% 100%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: shimmer 4s infinite;
        }
        
        @keyframes shimmer {
            0% {
                background-position: -200% 0;
            }
            100% {
                background-position: 200% 0;
            }
        }
        
        .gradient-text {
            background: linear-gradient(90deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .feature-pulse {
            animation: featurePulse 4s infinite;
        }
        
        @keyframes featurePulse {
            0%, 100% {
                transform: scale(1);
                box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.3);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 0 0 8px rgba(16, 185, 129, 0);
            }
        }
        
        .page-turn {
            animation: pageTurn 1.5s ease-out;
        }
        
        @keyframes pageTurn {
            0% {
                transform: perspective(1000px) rotateY(90deg);
                opacity: 0;
            }
            100% {
                transform: perspective(1000px) rotateY(0deg);
                opacity: 1;
            }
        }
        
        .slide-up {
            animation: slideUp 0.8s ease-out;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .knowledge-flow {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -1;
        }
        
        .flow-path {
            position: absolute;
            width: 2px;
            height: 100px;
            background: linear-gradient(to bottom, transparent, var(--secondary), transparent);
            animation: flow 8s linear infinite;
        }
        
        @keyframes flow {
            0% {
                transform: translateY(-100px);
                opacity: 0;
            }
            10% {
                opacity: 1;
            }
            90% {
                opacity: 1;
            }
            100% {
                transform: translateY(100vh);
                opacity: 0;
            }
        }
        
        .morphing-shapes {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            z-index: -2;
        }
        
        .morph {
            position: absolute;
            border-radius: 50%;
            background: rgba(37, 99, 235, 0.05);
            filter: blur(40px);
            animation: morph 15s infinite;
        }
        
        @keyframes morph {
            0%, 100% {
                border-radius: 50%;
                transform: scale(1) rotate(0deg);
            }
            25% {
                border-radius: 40% 60% 70% 30% / 40% 40% 60% 50%;
                transform: scale(1.2) rotate(90deg);
            }
            50% {
                border-radius: 60% 40% 30% 70% / 60% 30% 70% 40%;
                transform: scale(1.1) rotate(180deg);
            }
            75% {
                border-radius: 30% 60% 70% 40% / 50% 60% 30% 60%;
                transform: scale(1.3) rotate(270deg);
            }
        }
        
        .typing-animation {
            overflow: hidden;
            border-right: 2px solid var(--accent);
            white-space: nowrap;
            animation: typing 3.5s steps(40, end), blink-caret 0.75s step-end infinite;
        }
        
        @keyframes typing {
            from { width: 0 }
            to { width: 100% }
        }
        
        @keyframes blink-caret {
            from, to { border-color: transparent }
            50% { border-color: var(--accent) }
        }
        
        .wisdom-orb {
            position: absolute;
            width: 300px;
            height: 300px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(37, 99, 235, 0.08) 0%, rgba(14, 165, 233, 0.05) 70%, transparent 100%);
            filter: blur(20px);
            animation: orbFloat 20s ease-in-out infinite;
            z-index: -1;
        }
        
        @keyframes orbFloat {
            0%, 100% {
                transform: translate(0, 0) scale(1);
            }
            25% {
                transform: translate(100px, 50px) scale(1.1);
            }
            50% {
                transform: translate(50px, 100px) scale(0.9);
            }
            75% {
                transform: translate(-50px, 75px) scale(1.05);
            }
        }
        
        .accent-border {
            border-left: 4px solid var(--accent);
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            background: linear-gradient(90deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <!-- Animated Background Elements -->
    <div class="knowledge-graph" id="knowledgeGraph"></div>
    <div class="morphing-shapes">
        <div class="morph" style="width: 400px; height: 400px; top: 10%; left: 5%; animation-delay: 0s;"></div>
        <div class="morph" style="width: 300px; height: 300px; bottom: 10%; right: 5%; animation-delay: 5s;"></div>
        <div class="morph" style="width: 500px; height: 500px; top: 50%; left: 50%; animation-delay: 10s;"></div>
    </div>
    <div class="wisdom-orb" style="top: 20%; left: 10%;"></div>
    <div class="wisdom-orb" style="bottom: 20%; right: 10%; animation-delay: 10s;"></div>
    
    <!-- Floating Education Icons -->
    <i class="floating-element fas fa-book" style="top: 15%; left: 15%; animation-delay: 0s; color: rgba(37, 99, 235, 0.08);"></i>
    <i class="floating-element fas fa-graduation-cap" style="top: 25%; right: 20%; animation-delay: 2s; color: rgba(14, 165, 233, 0.08);"></i>
    <i class="floating-element fas fa-pencil-alt" style="bottom: 30%; left: 20%; animation-delay: 4s; color: rgba(16, 185, 129, 0.08);"></i>
    <i class="floating-element fas fa-award" style="bottom: 15%; right: 15%; animation-delay: 6s; color: rgba(37, 99, 235, 0.08);"></i>
    
    <div class="container mx-auto px-4 max-w-6xl page-turn">
        <div class="text-center mb-12 slide-up">
            <div class="inline-block mb-6 feature-pulse p-4 rounded-full bg-white border border-blue-100 shadow-sm">
                <div class="w-24 h-24 mx-auto bg-gradient-to-br from-blue-500 to-blue-600 rounded-full flex items-center justify-center shadow-lg">
                    <i class="fas fa-graduation-cap text-white text-3xl"></i>
                </div>
            </div>
            <h1 class="text-5xl md:text-6xl font-bold text-slate-800 mb-4 title-animation">NexusMarks</h1>
            <p class="text-xl text-slate-600 max-w-2xl mx-auto typing-animation">Student Management System - Where Knowledge Meets Progress</p>
        </div>
        

        
        <div class="main-container rounded-2xl overflow-hidden">
            <div class="md:flex">
                <!-- Left Side - Welcome Section -->
                <div class="md:w-2/5 bg-gradient-to-br from-blue-50 to-indigo-50 text-slate-800 p-10 flex flex-col justify-center relative overflow-hidden">
                    <div class="knowledge-flow" id="knowledgeFlow"></div>
                    
                    <div class="relative z-10">
                        <h2 class="text-3xl font-bold mb-6 gradient-text">Welcome to NexusMarks</h2>
                        <p class="text-slate-600 mb-8 text-lg">A comprehensive platform designed to track, analyze, and enhance academic performance through innovative technology.</p>
                        
                        <div class="space-y-6">
                            <div class="flex items-center slide-up" style="animation-delay: 0.2s">
                                <div class="icon-container p-3 rounded-full mr-4">
                                    <i class="fas fa-chart-line text-white"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-800">Performance Analytics</h3>
                                    <p class="text-slate-500 text-sm">Track progress with detailed insights</p>
                                </div>
                            </div>
                            
                            <div class="flex items-center slide-up" style="animation-delay: 0.4s">
                                <div class="icon-container p-3 rounded-full mr-4">
                                    <i class="fas fa-shield-alt text-white"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-800">Secure Data</h3>
                                    <p class="text-slate-500 text-sm">Your information is protected</p>
                                </div>
                            </div>
                            
                            <div class="flex items-center slide-up" style="animation-delay: 0.6s">
                                <div class="icon-container p-3 rounded-full mr-4">
                                    <i class="fas fa-rocket text-white"></i>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-800">Fast Processing</h3>
                                    <p class="text-slate-500 text-sm">Quick access to results and reports</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-10 pt-6 border-t border-blue-100 pl-4 accent-border">
                            <p class="text-slate-500 text-sm italic">"Education is the most powerful weapon which you can use to change the world." - Nelson Mandela</p>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side - Login Options -->
                <div class="md:w-3/5 p-10">
                    <div class="text-center mb-10">
                        <h2 class="text-3xl font-bold text-slate-800 mb-2">Access Your Portal</h2>
                        <p class="text-slate-600">Select your role to continue your educational journey</p>
                    </div>
                    
                    <!-- Login Cards -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Student Login -->
                        <a href="login.php?role=student" class="block group">
                            <div class="role-card rounded-xl p-6 h-full flex flex-col">
                                <div class="flex items-start mb-4">
                                    <div class="icon-container p-4 rounded-xl mr-4">
                                        <i class="fas fa-user-graduate text-white text-xl"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-bold text-slate-800 text-lg">Student Portal</h3>
                                        <p class="text-slate-500 text-sm mt-1">Access your academic journey</p>
                                    </div>
                                    <div class="text-slate-400 group-hover:text-blue-500 transition-colors duration-300">
                                        <i class="fas fa-arrow-right"></i>
                                    </div>
                                </div>
                                <p class="text-slate-500 text-sm flex-grow">View your marks, track performance, and access learning resources tailored to your progress.</p>
                                <div class="mt-4 pt-4 border-t border-blue-50 flex justify-between text-xs text-slate-400">
                                    <span><i class="fas fa-chart-bar mr-1"></i> Analytics</span>
                                    <span><i class="fas fa-book-open mr-1"></i> Resources</span>
                                    <span><i class="fas fa-trophy mr-1"></i> Achievements</span>
                                </div>
                            </div>
                        </a>
                        
                        <!-- Teacher Login -->
                        <a href="login.php?role=teacher" class="block group">
                            <div class="role-card rounded-xl p-6 h-full flex flex-col">
                                <div class="flex items-start mb-4">
                                    <div class="icon-container p-4 rounded-xl mr-4">
                                        <i class="fas fa-chalkboard-teacher text-white text-xl"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-bold text-slate-800 text-lg">Educator Portal</h3>
                                        <p class="text-slate-500 text-sm mt-1">Guide and evaluate students</p>
                                    </div>
                                    <div class="text-slate-400 group-hover:text-blue-500 transition-colors duration-300">
                                        <i class="fas fa-arrow-right"></i>
                                    </div>
                                </div>
                                <p class="text-slate-500 text-sm flex-grow">Enter marks, monitor class performance, and provide valuable feedback to help students grow.</p>
                                <div class="mt-4 pt-4 border-t border-blue-50 flex justify-between text-xs text-slate-400">
                                    <span><i class="fas fa-edit mr-1"></i> Grading</span>
                                    <span><i class="fas fa-users mr-1"></i> Management</span>
                                    <span><i class="fas fa-comments mr-1"></i> Feedback</span>
                                </div>
                            </div>
                        </a>
                        
                        <!-- COE Login -->
                        <a href="login.php?role=coe" class="block group">
                            <div class="role-card rounded-xl p-6 h-full flex flex-col">
                                <div class="flex items-start mb-4">
                                    <div class="icon-container p-4 rounded-xl mr-4">
                                        <i class="fas fa-user-tie text-white text-xl"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-bold text-slate-800 text-lg">Administration</h3>
                                        <p class="text-slate-500 text-sm mt-1">Manage academic operations</p>
                                    </div>
                                    <div class="text-slate-400 group-hover:text-blue-500 transition-colors duration-300">
                                        <i class="fas fa-arrow-right"></i>
                                    </div>
                                </div>
                                <p class="text-slate-500 text-sm flex-grow">Oversee exams, generate comprehensive reports, and ensure the smooth functioning of academic processes.</p>
                                <div class="mt-4 pt-4 border-t border-blue-50 flex justify-between text-xs text-slate-400">
                                    <span><i class="fas fa-clipboard-list mr-1"></i> Reports</span>
                                    <span><i class="fas fa-cogs mr-1"></i> Management</span>
                                    <span><i class="fas fa-chart-pie mr-1"></i> Analytics</span>
                                </div>
                            </div>
                        </a>
                        
                        <!-- Parent Login -->
                        <a href="#" class="block group">
                            <div class="role-card rounded-xl p-6 h-full flex flex-col opacity-80">
                                <div class="flex items-start mb-4">
                                    <div class="bg-slate-200 p-4 rounded-xl mr-4">
                                        <i class="fas fa-user-friends text-slate-500 text-xl"></i>
                                    </div>
                                    <div class="flex-1">
                                        <h3 class="font-bold text-slate-800 text-lg">Parent Portal</h3>
                                        <p class="text-slate-500 text-sm mt-1">Monitor student progress</p>
                                    </div>
                                    <div class="text-slate-400">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                </div>
                                <p class="text-slate-500 text-sm flex-grow">Coming soon: Track your child's academic performance and receive important updates.</p>
                                <div class="mt-4 pt-4 border-t border-blue-50 text-center text-xs text-slate-400">
                                    <span><i class="fas fa-clock mr-1"></i> Coming Soon</span>
                                </div>
                            </div>
                        </a>
                    </div>
                    
                    <div class="mt-10 text-center text-sm text-slate-500">
                        <p>Need assistance? <a href="#" class="text-blue-500 hover:underline font-medium">Contact our support team</a></p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="mt-8 text-center text-slate-500 text-sm">
            <p>&copy; 2025 NexusMarks - Student Management System. Empowering education through technology. <br> Developed by Saquib Nazeer</p>
        </div>
    </div>

    <script>
        // Create knowledge graph nodes and connections
        document.addEventListener('DOMContentLoaded', function() {
            const graph = document.getElementById('knowledgeGraph');
            const nodeCount = 25;
            
            // Create nodes
            for (let i = 0; i < nodeCount; i++) {
                const node = document.createElement('div');
                node.classList.add('node');
                
                // Random position
                const left = Math.random() * 100;
                const top = Math.random() * 100;
                node.style.left = `${left}%`;
                node.style.top = `${top}%`;
                
                // Random animation delay
                const delay = Math.random() * 3;
                node.style.animationDelay = `${delay}s`;
                
                graph.appendChild(node);
            }
            
            // Create connections between some nodes
            const nodes = document.querySelectorAll('.node');
            nodes.forEach((node, index) => {
                if (index < nodes.length - 1) {
                    const nextNode = nodes[index + 1];
                    
                    const nodeRect = node.getBoundingClientRect();
                    const nextNodeRect = nextNode.getBoundingClientRect();
                    
                    const x1 = nodeRect.left + nodeRect.width / 2;
                    const y1 = nodeRect.top + nodeRect.height / 2;
                    const x2 = nextNodeRect.left + nextNodeRect.width / 2;
                    const y2 = nextNodeRect.top + nextNodeRect.height / 2;
                    
                    const length = Math.sqrt(Math.pow(x2 - x1, 2) + Math.pow(y2 - y1, 2));
                    const angle = Math.atan2(y2 - y1, x2 - x1) * 180 / Math.PI;
                    
                    const connection = document.createElement('div');
                    connection.classList.add('connection');
                    connection.style.width = `${length}px`;
                    connection.style.left = `${x1}px`;
                    connection.style.top = `${y1}px`;
                    connection.style.transform = `rotate(${angle}deg)`;
                    connection.style.opacity = '0.3';
                    
                    graph.appendChild(connection);
                }
            });
            
            // Create knowledge flow
            const knowledgeFlow = document.getElementById('knowledgeFlow');
            for (let i = 0; i < 8; i++) {
                const flow = document.createElement('div');
                flow.classList.add('flow-path');
                
                // Random position
                const left = Math.random() * 100;
                flow.style.left = `${left}%`;
                
                // Random animation delay
                const delay = Math.random() * 8;
                flow.style.animationDelay = `${delay}s`;
                
                knowledgeFlow.appendChild(flow);
            }
            
            // Add interactive effects to role cards
            const roleCards = document.querySelectorAll('.role-card');
            roleCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                    this.style.borderColor = '#2563eb';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                    this.style.borderColor = '#e2e8f0';
                });
            });
            
            // Add typing animation reset for demonstration
            setTimeout(() => {
                const typingElement = document.querySelector('.typing-animation');
                typingElement.style.animation = 'none';
                setTimeout(() => {
                    typingElement.style.animation = 'typing 3.5s steps(40, end), blink-caret 0.75s step-end infinite';
                }, 100);
            }, 4000);
        });
    </script>
</body>
</html>