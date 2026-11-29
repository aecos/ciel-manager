<?php
declare(strict_types=1);
// Small, intentionally HTML-free Markdown dialect; no external scripts or remote images.
function inlineMd(string $s,string $id): string {
 $tokens=[]; $stash=function(string $html)use(&$tokens):string{$key="\x1A".count($tokens)."\x1A";$tokens[$key]=$html;return $key;};
 $s=str_replace("\x1A",'', $s);
 $s=preg_replace_callback('/`([^`\n]+)`/',fn($m)=>$stash('<code>'.e($m[1]).'</code>'),$s);
 $s=preg_replace_callback('/(!?)\[([^\]\n]*)\]\(([^\s()]+)\)/',function($m)use($stash,$id){$p=$m[3];if(assetOK($p)){$u=e(url(['asset'=>$p,'course'=>$id]));if($m[1]==='!'&&str_starts_with($p,'images/'))return $stash('<img loading="lazy" src="'.$u.'" alt="'.e($m[2]).'">');return $stash('<a href="'.$u.'">'.e($m[2]).'</a>');}if($m[1]===''&&preg_match('~\Ahttps?://[^\s]+\z~i',$p))return $stash('<a rel="noopener noreferrer" href="'.e($p).'">'.e($m[2]).'</a>');return $m[0];},$s);
 $s=e($s);$s=preg_replace('/\*\*([^*\n]+)\*\*/','<strong>$1</strong>',$s);$s=preg_replace('/(?<!\*)\*([^*\n]+)\*/','<em>$1</em>',$s);return strtr($s,$tokens);
}
function markdown(string $s,string $id): string {
 $lines=preg_split('/\r\n|\r|\n/',$s);$out='';$i=0;$n=count($lines);
 $in=fn($x)=>inlineMd($x,$id);
 while($i<$n){$l=$lines[$i];if(trim($l)===''){$i++;continue;}
 if(preg_match('/^```([a-zA-Z0-9_+-]*)\s*$/',$l,$m)){$i++;$code=[];while($i<$n&&!preg_match('/^```\s*$/',$lines[$i]))$code[]=$lines[$i++];if($i<$n)$i++;$out.='<pre><span class="code-label">'.e($m[1]?:'CODE').'</span><button type="button" class="copy-code">Copier</button><code class="language-'.e($m[1]).'">'.e(implode("\n",$code)).'</code></pre>';continue;}
 if(preg_match('/^(#{1,6})\s+(.+)$/',$l,$m)){$h=min(6,strlen($m[1])+1);$out.="<h$h>".$in($m[2])."</h$h>";$i++;continue;}
 if(preg_match('/^\s*(?:---+|\*\*\*+)\s*$/',$l)){$out.='<hr>';$i++;continue;}
 if(preg_match('/^>\s?(.*)$/',$l,$m)){$parts=[];while($i<$n&&preg_match('/^>\s?(.*)$/',$lines[$i],$m)){$parts[]=$in($m[1]);$i++;}$out.='<blockquote>'.implode('<br>',$parts).'</blockquote>';continue;}
 if(str_contains($l,'|')&&isset($lines[$i+1])&&preg_match('/^\s*\|?\s*:?-{3,}:?\s*(?:\|\s*:?-{3,}:?\s*)+\|?\s*$/',$lines[$i+1])){$cells=fn($x)=>array_map('trim',explode('|',trim(trim($x),'|')));$out.='<div class="table-scroll"><table><thead><tr>';foreach($cells($l) as $c)$out.='<th>'.$in($c).'</th>';$out.='</tr></thead><tbody>';$i+=2;while($i<$n&&str_contains($lines[$i],'|')&&trim($lines[$i])!==''){$out.='<tr>';foreach($cells($lines[$i++]) as $c)$out.='<td>'.$in($c).'</td>';$out.='</tr>';}$out.='</tbody></table></div>';continue;}
 if(preg_match('/^\s*([-+*]|\d+\.)\s+(.+)$/',$l,$m)){$tag=ctype_digit($m[1][0])?'ol':'ul';$out.="<$tag>";while($i<$n&&preg_match('/^\s*([-+*]|\d+\.)\s+(.+)$/',$lines[$i],$m)&&(ctype_digit($m[1][0])? 'ol':'ul')===$tag){$out.='<li>'.$in($m[2]).'</li>';$i++;}$out.="</$tag>";continue;}
 $out.='<p>'.$in($l).'</p>';$i++;
 }return $out;
}
