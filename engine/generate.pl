use FindBin; use lib $FindBin::Bin;
use JSON::PP;
my ($mode,$word,$class)=@ARGV;
die 'Invalid word' unless defined $word && $word =~ /\A[a-z][a-z'\-]{0,79}\z/;

my $mf;
{
 open my $quiet, '>', \my $debug or die $!;
 local *STDOUT=$quiet;
 if ($mode eq 'noun') {
 require 'lib_morph_nouns.pl';
 my %f=('1'=>\&find_fdform,'2'=>\&find_sdform,'3'=>\&find_tdform_reg, map { ("3.$_" => main->can("find_tdform_irr$_")) } (1..6,8));
 die 'Invalid class' unless $f{$class};
 $mf=$f{$class}->($word);
 } elsif ($mode eq 'verb') {
 require 'lib_morph_verbs.pl';
 die 'Expected infinitive' unless $word =~ /t'a$/;
 $class= $word =~ /[ys]{1,2}ut'a$/ ? '2' : $word =~ /chut'a$/ ? '3' : $word =~ /(?:nut'a|n'd'ut'a)$/ ? '1.1' : '1.2';
 my %f=('1.1'=>\&find_fcform_nu,'1.2'=>\&find_fcform_no_nu,'2'=>\&find_scform,'3'=>\&find_tcform);
 $mf=$f{$class}->($word);
 } else {die 'Invalid mode'}
}
require 'lib_print.pm';
my @rows=map { +{key=>$_, label=>($mode eq 'noun' ? $desc_noun_forms{$_} : get_verb_desc($_)) || $_, forms=>$mf->{$_}} } sort keys %$mf;
print encode_json({class=>$class,rows=>\@rows});
