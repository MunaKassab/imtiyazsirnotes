<?php
require_once __DIR__.'/../backend/auth.php';
require_admin();
require_once __DIR__.'/../backend/functions.php';

$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'save';
 $id=(int)($_POST['id']??0);

 if($action==='delete'){
  $s=$pdo->prepare("SELECT pdf_file FROM posts WHERE id=?");
  $s->execute([$id]);$file=$s->fetchColumn();
  if($file && basename($file)===$file && is_file(__DIR__.'/../uploads/pdf/'.$file)) unlink(__DIR__.'/../uploads/pdf/'.$file);
  $pdo->prepare("DELETE FROM posts WHERE id=?")->execute([$id]);
  header('Location: posts.php');exit;
 }

 if($action==='save'){
  $subject=(int)$_POST['subject_id'];
  $chapter=(int)($_POST['chapter_id']??0);
  $title=trim($_POST['title']);
  $content=trim($_POST['content']);
  $status=$_POST['status']==='published'?'published':'draft';
  $old='';
  if($id){
   $s=$pdo->prepare("SELECT pdf_file FROM posts WHERE id=?");
   $s->execute([$id]);$old=$s->fetchColumn()?:'';
  }
  $file=$old;

  if(isset($_FILES['pdf']) && $_FILES['pdf']['error']!==UPLOAD_ERR_NO_FILE){
   if($_FILES['pdf']['error']!==UPLOAD_ERR_OK || $_FILES['pdf']['size']>20*1024*1024){
    $error='Upload failed or PDF is larger than 20 MB.';
   }else{
    $tmp=$_FILES['pdf']['tmp_name'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if($mime!=='application/pdf' || strtolower(pathinfo($_FILES['pdf']['name'],PATHINFO_EXTENSION))!=='pdf'){
     $error='Only valid PDF files are allowed.';
    }else{
     $new=bin2hex(random_bytes(16)).'.pdf';
     if(move_uploaded_file($tmp,__DIR__.'/../uploads/pdf/'.$new)){
      if($old && basename($old)===$old && is_file(__DIR__.'/../uploads/pdf/'.$old))unlink(__DIR__.'/../uploads/pdf/'.$old);
      $file=$new;
     }else{$error='Could not save uploaded PDF.';}
    }
   }
  }

  if(!$error){
   if($id){
    $s=$pdo->prepare("UPDATE posts SET subject_id=?,chapter_id=?,title=?,content=?,pdf_file=?,status=? WHERE id=?");
    $s->execute([$subject,$chapter?:null,$title,$content,$file,$status,$id]);
   }else{
    $s=$pdo->prepare("INSERT INTO posts(subject_id,chapter_id,title,content,pdf_file,status) VALUES(?,?,?,?,?,?)");
    $s->execute([$subject,$chapter?:null,$title,$content,$file,$status]);
   }
   header('Location: posts.php');exit;
  }
 }
}

$subjects=$pdo->query("SELECT * FROM subjects ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$chapters=$pdo->query("SELECT * FROM chapters ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$edit=null;
if(isset($_GET['edit'])){
 $s=$pdo->prepare("SELECT * FROM posts WHERE id=?");
 $s->execute([(int)$_GET['edit']]);$edit=$s->fetch(PDO::FETCH_ASSOC);
}
$items=$pdo->query("SELECT p.*,s.name subject,c.name chapter FROM posts p LEFT JOIN subjects s ON s.id=p.subject_id LEFT JOIN chapters c ON c.id=p.chapter_id ORDER BY p.id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Notes Manager</title>
<style>body{font-family:Arial;background:#f1f5fb;padding:18px}.box{max-width:850px;margin:auto;background:white;padding:20px;border-radius:12px}input,textarea,select{width:100%;padding:12px;margin:8px 0 15px;box-sizing:border-box;border:1px solid #ccc;border-radius:7px}button,a{padding:10px 14px;background:#0756c9;color:white;border:0;border-radius:6px;text-decoration:none;display:inline-block}.item{padding:14px;border:1px solid #ddd;margin:12px 0;border-radius:8px}.del{background:#d33}.error{color:#c00}</style></head><body><div class="box">
<h2>Notes & PDF Manager</h2><a href="dashboard.php">Dashboard</a>
<?php if($error): ?><p class="error"><?= e($error) ?></p><?php endif; ?>
<h3><?= $edit?'Edit Note':'Add New Note' ?></h3>
<?php if(!$subjects): ?><p>Create a subject first.</p><?php else: ?>
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
<label>Subject</label><select name="subject_id" required><?php foreach($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= (int)($edit['subject_id']??0)==$s['id']?'selected':'' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
<label>Chapter</label><select name="chapter_id"><option value="0">No chapter</option><?php foreach($chapters as $c): ?><option value="<?= $c['id'] ?>" <?= (int)($edit['chapter_id']??0)==$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select>
<label>Note Title</label><input name="title" required value="<?= e($edit['title']??'') ?>">
<label>Note Content</label><textarea name="content" rows="5"><?= e($edit['content']??'') ?></textarea>
<label>PDF (Max 20 MB)</label><input type="file" name="pdf" accept="application/pdf">
<?php if(!empty($edit['pdf_file'])): ?><p>Current PDF: <?= e($edit['pdf_file']) ?></p><?php endif; ?>
<label>Status</label><select name="status"><option value="draft" <?= ($edit['status']??'draft')==='draft'?'selected':'' ?>>Draft</option><option value="published" <?= ($edit['status']??'')==='published'?'selected':'' ?>>Published</option></select>
<button>Save Note</button></form><?php endif; ?>
<h3>All Notes</h3>
<?php foreach($items as $x): ?><div class="item"><b><?= e($x['title']) ?></b><p><?= e($x['subject']??'') ?> / <?= e($x['chapter']??'No chapter') ?> / <?= e($x['status']) ?></p>
<?php if($x['pdf_file']): ?><a href="../uploads/pdf/<?= rawurlencode($x['pdf_file']) ?>" target="_blank">View PDF</a><?php endif; ?>
<a href="?edit=<?= $x['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Delete this note?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="del">Delete</button></form>
</div><?php endforeach; ?>
</div></body></html>
