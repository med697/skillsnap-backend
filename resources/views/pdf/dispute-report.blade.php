<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispute Report - Agreement #{{ $reportData['agreement']['id'] }}</title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: #333;
            margin: 0;
            padding: 20px;
            background-color: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2c3e50;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 24px;
        }
        .header .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            margin-top: 5px;
        }
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-title {
            background-color: #ecf0f1;
            padding: 10px 15px;
            font-weight: bold;
            color: #2c3e50;
            border-left: 4px solid #3498db;
            margin-bottom: 15px;
        }
        .info-grid {
            display: table;
            width: 100%;
            border-collapse: collapse;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            width: 30%;
            padding: 8px;
            font-weight: bold;
            color: #2c3e50;
            border-bottom: 1px solid #ecf0f1;
        }
        .info-value {
            display: table-cell;
            width: 70%;
            padding: 8px;
            border-bottom: 1px solid #ecf0f1;
        }
        .timeline {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .timeline-item {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            border-bottom: 1px solid #dee2e6;
        }
        .timeline-item:last-child {
            border-bottom: none;
        }
        .timeline-date {
            font-weight: bold;
            color: #2c3e50;
        }
        .timeline-event {
            color: #555;
        }
        .payment-summary {
            background-color: #e8f5e8;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #27ae60;
        }
        .dispute-details {
            background-color: #fff3cd;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #ffc107;
        }
        .evidence-list {
            list-style: none;
            padding: 0;
        }
        .evidence-item {
            background-color: #f8f9fa;
            padding: 10px;
            margin: 5px 0;
            border-radius: 3px;
            border-left: 3px solid #6c757d;
        }
        .chat-logs {
            max-height: 200px;
            overflow-y: auto;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .chat-entry {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        .chat-entry:last-child {
            border-bottom: none;
        }
        .chat-sender {
            font-weight: bold;
            color: #2c3e50;
        }
        .chat-time {
            color: #7f8c8d;
            font-size: 12px;
        }
        .chat-message {
            margin-top: 5px;
            color: #555;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ecf0f1;
            text-align: center;
            color: #7f8c8d;
            font-size: 12px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-completed { background-color: #d4edda; color: #155724; }
        .status-disputed { background-color: #f8d7da; color: #721c24; }
        .status-funded { background-color: #d1ecf1; color: #0c5460; }
    </style>
</head>
<body>
    <div class="header">
        <h1>DISPUTE RESOLUTION REPORT</h1>
        <div class="subtitle">
            Agreement #{{ $reportData['agreement']['id'] }} | 
            Generated on {{ now()->format('F j, Y \a\t g:i A') }}
        </div>
    </div>

    <!-- Agreement Overview -->
    <div class="section">
        <div class="section-title">📋 AGREEMENT OVERVIEW</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-label">Job Title:</div>
                <div class="info-value">{{ $reportData['agreement']['title'] }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Description:</div>
                <div class="info-value">{{ $reportData['agreement']['description'] }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Start Date:</div>
                <div class="info-value">{{ $reportData['agreement']['start_date'] }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">End Date:</div>
                <div class="info-value">{{ $reportData['agreement']['end_date'] }}</div>
            </div>
            <div class="info-row">
                <div class="info-label">Status:</div>
                <div class="info-value">
                    <span class="status-badge status-{{ strtolower($reportData['agreement']['status'] ?? 'pending') }}">
                        {{ $reportData['agreement']['status'] ?? 'Pending' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Parties Information -->
    <div class="section">
        <div class="section-title">👥 PARTIES INVOLVED</div>
        
        <div style="margin-bottom: 20px;">
            <h4 style="color: #2c3e50; margin-bottom: 10px;">Client Information</h4>
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-label">Name:</div>
                    <div class="info-value">{{ $reportData['client']['name'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Email:</div>
                    <div class="info-value">{{ $reportData['client']['email'] }}</div>
                </div>
                @if($reportData['client']['signed_at'])
                <div class="info-row">
                    <div class="info-label">Signed At:</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($reportData['client']['signed_at'])->format('F j, Y \a\t g:i A') }}</div>
                </div>
                @endif
            </div>
        </div>

        <div>
            <h4 style="color: #2c3e50; margin-bottom: 10px;">Worker Information</h4>
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-label">Name:</div>
                    <div class="info-value">{{ $reportData['worker']['name'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Email:</div>
                    <div class="info-value">{{ $reportData['worker']['email'] }}</div>
                </div>
                @if($reportData['worker']['signed_at'])
                <div class="info-row">
                    <div class="info-label">Signed At:</div>
                    <div class="info-value">{{ \Carbon\Carbon::parse($reportData['worker']['signed_at'])->format('F j, Y \a\t g:i A') }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Timeline -->
    <div class="section">
        <div class="section-title">⏰ PROJECT TIMELINE</div>
        <div class="timeline">
            @if($reportData['timeline']['created_at'])
            <div class="timeline-item">
                <span class="timeline-event">Agreement Created</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['created_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
            @if($reportData['timeline']['payment_made_at'])
            <div class="timeline-item">
                <span class="timeline-event">Payment Made</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['payment_made_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
            @if($reportData['timeline']['work_started_at'])
            <div class="timeline-item">
                <span class="timeline-event">Work Started</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['work_started_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
            @if($reportData['timeline']['proof_submitted_at'])
            <div class="timeline-item">
                <span class="timeline-event">Proof Submitted</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['proof_submitted_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
            @if($reportData['timeline']['disputed_at'])
            <div class="timeline-item">
                <span class="timeline-event">Dispute Raised</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['disputed_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
            @if($reportData['timeline']['admin_resolved_at'])
            <div class="timeline-item">
                <span class="timeline-event">Admin Resolution</span>
                <span class="timeline-date">{{ \Carbon\Carbon::parse($reportData['timeline']['admin_resolved_at'])->format('M j, Y g:i A') }}</span>
            </div>
            @endif
        </div>
    </div>

    <!-- Payment Details -->
    <div class="section">
        <div class="section-title">💰 PAYMENT INFORMATION</div>
        <div class="payment-summary">
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-label">Total Price:</div>
                    <div class="info-value">${{ number_format($reportData['payment_details']['total_price'], 2) }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Escrow Amount:</div>
                    <div class="info-value">${{ number_format($reportData['payment_details']['escrow_amount'], 2) }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Platform Fee:</div>
                    <div class="info-value">${{ number_format($reportData['payment_details']['platform_fee'], 2) }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Worker Payout:</div>
                    <div class="info-value">${{ number_format($reportData['payment_details']['worker_payout'], 2) }}</div>
                </div>
                @if($reportData['payment_details']['refund_amount'])
                <div class="info-row">
                    <div class="info-label">Refund Amount:</div>
                    <div class="info-value">${{ number_format($reportData['payment_details']['refund_amount'], 2) }}</div>
                </div>
                @endif
                <div class="info-row">
                    <div class="info-label">Payment Status:</div>
                    <div class="info-value">
                        <span class="status-badge status-{{ strtolower($reportData['payment_details']['payment_status']) }}">
                            {{ $reportData['payment_details']['payment_status'] }}
                        </span>
                    </div>
                </div>
                @if($reportData['payment_details']['payment_intent_id'])
                <div class="info-row">
                    <div class="info-label">Payment Intent ID:</div>
                    <div class="info-value">{{ $reportData['payment_details']['payment_intent_id'] }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Dispute Information -->
    @if($reportData['dispute']['reason'])
    <div class="section">
        <div class="section-title">⚠️ DISPUTE DETAILS</div>
        <div class="dispute-details">
            <div class="info-grid">
                <div class="info-row">
                    <div class="info-label">Dispute Reason:</div>
                    <div class="info-value">{{ $reportData['dispute']['reason'] }}</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Raised By:</div>
                    <div class="info-value">{{ ucfirst($reportData['dispute']['raised_by']) }}</div>
                </div>
                @if($reportData['dispute']['admin_decision'])
                <div class="info-row">
                    <div class="info-label">Admin Decision:</div>
                    <div class="info-value">{{ ucfirst(str_replace('_', ' ', $reportData['dispute']['admin_decision'])) }}</div>
                </div>
                @endif
                @if($reportData['dispute']['admin_reason'])
                <div class="info-row">
                    <div class="info-label">Admin Reasoning:</div>
                    <div class="info-value">{{ $reportData['dispute']['admin_reason'] }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif

    <!-- Evidence -->
    @if(!empty($reportData['evidence']))
    <div class="section">
        <div class="section-title">📎 DISPUTE EVIDENCE</div>
        <ul class="evidence-list">
            @foreach($reportData['evidence'] as $evidence)
            <li class="evidence-item">
                <strong>Evidence:</strong> {{ $evidence }}
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Proof of Work -->
    @if(!empty($reportData['proof_of_work']))
    <div class="section">
        <div class="section-title">✅ PROOF OF WORK</div>
        <ul class="evidence-list">
            @foreach($reportData['proof_of_work'] as $proof)
            <li class="evidence-item">
                <strong>Proof:</strong> {{ $proof }}
            </li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Communication Logs -->
    @if(!empty($reportData['communication']))
    <div class="section">
        <div class="section-title">💬 COMMUNICATION LOGS</div>
        <div class="chat-logs">
            @foreach($reportData['communication'] as $chat)
            <div class="chat-entry">
                <div class="chat-sender">{{ $chat['sender'] ?? 'Unknown' }}</div>
                <div class="chat-time">{{ \Carbon\Carbon::parse($chat['timestamp'] ?? now())->format('M j, Y g:i A') }}</div>
                <div class="chat-message">{{ $chat['message'] ?? 'No message content' }}</div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <div class="footer">
        <p><strong>Generated by SkillSnap Platform</strong></p>
        <p>This report contains confidential information and should be handled appropriately.</p>
        <p>For legal purposes, this document serves as an official record of the dispute resolution process.</p>
    </div>
</body>
</html>

