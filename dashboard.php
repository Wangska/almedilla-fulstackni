<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle NFT creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_nft') {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url']);
    $price = floatval($_POST['price']);
    $token_id = trim($_POST['token_id']);
    $contract_address = trim($_POST['contract_address']);
    
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO nfts (user_id, name, description, image_url, price, token_id, contract_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $description, $image_url, $price, $token_id, $contract_address]);
            $success = "NFT added successfully!";
        } catch(PDOException $e) {
            $error = "Failed to add NFT: " . $e->getMessage();
        }
    } else {
        $error = "NFT name is required";
    }
}

// Get user's NFTs
try {
    $stmt = $pdo->prepare("SELECT * FROM nfts WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    $nfts = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Failed to load NFTs: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - NFT Collection</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-dark: #0a0a0a;
            --secondary-dark: #1a1a1a;
            --accent-green: #00ff88;
            --accent-blue: #00d4ff;
            --accent-purple: #8b5cf6;
            --text-primary: #ffffff;
            --text-secondary: #a1a1aa;
            --border-color: #27272a;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--primary-dark);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
        }
        
        .navbar {
            background: rgba(10, 10, 10, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border-color);
            padding: 1rem 0;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 1.8rem;
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .navbar-text {
            color: var(--text-secondary) !important;
            font-weight: 500;
        }
        
        .btn-outline-danger {
            border: 2px solid #ef4444;
            color: #ef4444;
            border-radius: 12px;
            padding: 8px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-outline-danger:hover {
            background: #ef4444;
            color: var(--primary-dark);
        }
        
        .card {
            background: var(--secondary-dark);
            border: 1px solid var(--border-color);
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }
        
        .card-header {
            background: var(--primary-dark);
            border-bottom: 1px solid var(--border-color);
            border-radius: 20px 20px 0 0 !important;
            padding: 1.5rem;
        }
        
        .card-header h5 {
            color: var(--text-primary);
            font-weight: 600;
            margin: 0;
        }
        
        .card-body {
            padding: 2rem;
        }
        
        .form-label {
            color: var(--text-primary);
            font-weight: 500;
            margin-bottom: 0.5rem;
        }
        
        .form-control {
            background: var(--primary-dark);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            color: var(--text-primary);
            padding: 12px 16px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            background: var(--primary-dark);
            border-color: var(--accent-green);
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(0, 255, 136, 0.25);
        }
        
        .form-control::placeholder {
            color: var(--text-secondary);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--accent-green), var(--accent-blue));
            border: none;
            border-radius: 12px;
            padding: 12px 24px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 255, 136, 0.3);
        }
        
        .nft-card {
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .nft-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 255, 136, 0.1);
        }
        
        .nft-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        
        .nft-card:hover .nft-image {
            transform: scale(1.05);
        }
        
        .nft-placeholder {
            width: 100%;
            height: 250px;
            background: var(--primary-dark);
            border: 2px dashed var(--border-color);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: 3rem;
        }
        
        .card-title {
            color: var(--text-primary);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .card-text {
            color: var(--text-secondary);
        }
        
        .text-primary {
            color: var(--accent-green) !important;
        }
        
        .text-muted {
            color: var(--text-secondary) !important;
        }
        
        .alert {
            border: none;
            border-radius: 15px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: rgba(0, 255, 136, 0.1);
            border-left: 4px solid var(--accent-green);
            color: var(--accent-green);
        }
        
        .alert-danger {
            background: rgba(239, 68, 68, 0.1);
            border-left: 4px solid #ef4444;
            color: #ef4444;
        }
        
        .section-title {
            color: var(--text-primary);
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--text-secondary);
            margin-bottom: 1rem;
        }
        
        .empty-state h5 {
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
        }
        
        .empty-state p {
            color: var(--text-secondary);
            margin: 0;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--secondary-dark);
            border: 1px solid var(--border-color);
            border-radius: 15px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--accent-green);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--accent-green);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-cube me-2"></i>NFT Collection
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!
                </span>
                <a class="btn btn-outline-danger" href="auth/logout.php">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Success/Error Messages -->
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Stats Section -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= count($nfts) ?></div>
                <div class="stat-label">Total NFTs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= count(array_filter($nfts, function($nft) { return !empty($nft['price']); })) ?></div>
                <div class="stat-label">Priced NFTs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= count(array_filter($nfts, function($nft) { return !empty($nft['image_url']); })) ?></div>
                <div class="stat-label">With Images</div>
            </div>
        </div>

        <!-- Add NFT Form -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>
                            <i class="fas fa-plus-circle me-2"></i>Add New NFT
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="add_nft">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="name" class="form-label">NFT Name *</label>
                                    <input type="text" class="form-control" id="name" name="name" required placeholder="Enter NFT name">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="price" class="form-label">Price (ETH)</label>
                                    <input type="number" step="0.01" class="form-control" id="price" name="price" placeholder="0.00">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Describe your NFT..."></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="image_url" class="form-label">Image URL</label>
                                    <input type="url" class="form-control" id="image_url" name="image_url" placeholder="https://example.com/image.jpg">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="token_id" class="form-label">Token ID</label>
                                    <input type="text" class="form-control" id="token_id" name="token_id" placeholder="Token ID">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="contract_address" class="form-label">Contract Address</label>
                                <input type="text" class="form-control" id="contract_address" name="contract_address" placeholder="0x...">
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Add NFT
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- NFTs Grid -->
        <div class="row">
            <div class="col-12">
                <h4 class="section-title">
                    <i class="fas fa-images me-2"></i>Your NFT Collection (<?= count($nfts) ?>)
                </h4>
            </div>
        </div>

        <div class="row">
            <?php if (empty($nfts)): ?>
                <div class="col-12">
                    <div class="card">
                        <div class="empty-state">
                            <i class="fas fa-cube"></i>
                            <h5>No NFTs yet</h5>
                            <p>Add your first NFT using the form above!</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($nfts as $nft): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card nft-card">
                            <?php if (!empty($nft['image_url'])): ?>
                                <img src="<?= htmlspecialchars($nft['image_url']) ?>" class="nft-image" alt="<?= htmlspecialchars($nft['name']) ?>">
                            <?php else: ?>
                                <div class="nft-placeholder">
                                    <i class="fas fa-image"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($nft['name']) ?></h5>
                                <?php if (!empty($nft['description'])): ?>
                                    <p class="card-text"><?= htmlspecialchars($nft['description']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($nft['price'])): ?>
                                    <p class="card-text">
                                        <strong class="text-primary"><?= number_format($nft['price'], 2) ?> ETH</strong>
                                    </p>
                                <?php endif; ?>
                                <div class="small text-muted">
                                    <i class="fas fa-calendar me-1"></i>
                                    <?= date('M j, Y', strtotime($nft['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
